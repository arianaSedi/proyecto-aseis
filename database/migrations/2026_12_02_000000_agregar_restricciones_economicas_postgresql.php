<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement(<<<'SQL'
            ALTER TABLE alternativas ADD CONSTRAINT chk_alternativas_economia CHECK (
                vida_util BETWEEN 1 AND 100
                AND porcentaje_salvamento BETWEEN 0 AND 100
                AND costos_anuales >= 0
                AND ingresos_anuales >= 0
            )
            SQL);
        DB::statement('ALTER TABLE cotizaciones ADD CONSTRAINT chk_cotizaciones_monto CHECK (monto > 0)');
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'pgsql') {
            return;
        }

        DB::statement('ALTER TABLE cotizaciones DROP CONSTRAINT chk_cotizaciones_monto');
        DB::statement('ALTER TABLE alternativas DROP CONSTRAINT chk_alternativas_economia');
    }
};
