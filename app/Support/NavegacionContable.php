<?php

namespace App\Support;

use Illuminate\Support\Facades\Gate;

class NavegacionContable
{
    public static function modulos(): array
    {
        $modulos = [];
        if (Gate::allows('contabilidad.ver')) {
            $modulos['contabilidad.index'] = ['Registro contable', 'contabilidad', 'Diario, mayor, hoja de trabajo, estados y caja general.'];
        }
        if (Gate::allows('costos.ver')) {
            $modulos['costos.index'] = ['Costos por evento', 'costos', 'Ingresos, costos y resultado por actividad.'];
        }

        return $modulos;
    }
}
