<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Los identificadores y expresiones son constantes de la migración.
    private const REGLAS = [
        'alternativas' => ['chk_alternativas_economia', 'vida_util BETWEEN 1 AND 100 AND porcentaje_salvamento BETWEEN 0 AND 100 AND costos_anuales >= 0 AND ingresos_anuales >= 0'],
        'cotizaciones' => ['chk_cotizaciones_monto', 'monto > 0'],
    ];

    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }
        foreach (self::REGLAS as $tabla => [$nombre, $condicion]) {
            if (DB::table($tabla)->whereRaw("NOT ($condicion)")->exists()) {
                throw new RuntimeException("Hay valores fuera de rango en $tabla. Revisa los registros antes de aplicar la migración.");
            }
        }
        foreach (self::REGLAS as $tabla => [$nombre, $condicion]) {
            if (! $this->existe($tabla, $nombre)) {
                DB::statement("ALTER TABLE $tabla ADD CONSTRAINT $nombre CHECK ($condicion)");
            }
        }
    }

    private function existe(string $tabla, string $nombre): bool
    {
        return DB::table('information_schema.table_constraints')
            ->where('table_schema', DB::connection()->getDatabaseName())
            ->where('table_name', $tabla)->where('constraint_name', $nombre)->exists();
    }

    public function down(): void
    {
        if (DB::getDriverName() === 'mysql') {
            foreach (self::REGLAS as $tabla => [$nombre]) {
                if ($this->existe($tabla, $nombre)) {
                    DB::statement("ALTER TABLE $tabla DROP CHECK $nombre");
                }
            }
        }
    }
};
