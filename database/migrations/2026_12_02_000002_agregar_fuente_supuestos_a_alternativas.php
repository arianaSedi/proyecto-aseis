<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Trazabilidad: cada alternativa guarda de dónde salen sus supuestos
// (vida útil, salvamento, costos e ingresos anuales).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('alternativas', function (Blueprint $table) {
            $table->text('fuente_supuestos')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('alternativas', function (Blueprint $table) {
            $table->dropColumn('fuente_supuestos');
        });
    }
};