<?php

namespace App\Support;

use Illuminate\Support\Facades\Gate;

class NavegacionEconomica
{
    public const LECTURA = ['alternativas.ver', 'cotizaciones.ver'];
    public const BORRADO = ['alternativas.eliminar', 'cotizaciones.eliminar'];

    public static function modulos(): array
    {
        $modulos = [];
        if (Gate::allows('matematica.ver')) {
            $modulos['economia.matematica'] = ['Matemática financiera', 'matematica', 'Interés, anualidades y equivalencias de tasas.'];
        }

        if (Gate::check(self::LECTURA)) {
            $modulos['alternativas.index'] = ['Alternativas', 'alternativas', 'Alternativas de inversión, cotizaciones y evidencias.'];
            foreach ([
                'evaluacion' => ['Evaluación económica', 'VPN, TIR, CAUE y comparación de inversiones.'],
                'depreciacion' => ['Depreciación', 'Tablas anuales por línea recta y suma de dígitos.'],
                'impuestos' => ['Después de impuestos', 'Flujos e indicadores después de impuestos.'],
                'reemplazo' => ['Reemplazo', 'Costo anual equivalente y vida económica.'],
            ] as $modulo => [$nombre, $descripcion]) {
                if (Gate::check(["$modulo.ver", "$modulo.calcular"])) {
                    $modulos["economia.$modulo"] = [$nombre, $modulo, $descripcion];
                }
            }
        } elseif (Gate::allows('alternativas.crear')) {
            $modulos['alternativas.create'] = ['Nueva alternativa', 'alternativas', 'Registrar una alternativa de inversión.'];
        }

        return $modulos;
    }

    public static function volverAAlternativas(?int $id = null): string
    {
        if (! Gate::check(self::LECTURA)) {
            return route('inicio');
        }

        return $id === null ? route('alternativas.index') : route('alternativas.show', $id);
    }
}
