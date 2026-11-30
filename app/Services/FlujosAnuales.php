<?php

namespace App\Services;

class FlujosAnuales
{
    public static function vpn(array $flujos, float $tasa): float
    {
        $valor = self::descontar($flujos, $tasa);
        return abs($valor) < 1e-10 ? 0.0 : $valor;
    }

    private static function descontar(array $flujos, float $tasa): float
    {
        $valor = 0.0;
        foreach (array_reverse($flujos) as $flujo) {
            $valor = $flujo + $valor / (1 + $tasa);
        }

        return $valor;
    }

    public static function tir(array $flujos): ?float
    {
        // Los módulos generan inversión inicial negativa y, como máximo, un cambio de signo.
        if ($flujos[0] >= 0 || max($flujos) <= 0) {
            return null;
        }

        $inferior = -1 + PHP_FLOAT_EPSILON;
        $superior = 1.0;
        if (self::descontar($flujos, $inferior) < 0) {
            return null;
        }
        while (self::descontar($flujos, $superior) > 0) {
            $superior *= 2;
        }
        for ($i = 0; $i < 200; $i++) {
            $medio = ($inferior + $superior) / 2;
            if (self::descontar($flujos, $medio) > 0) {
                $inferior = $medio;
            } else {
                $superior = $medio;
            }
        }

        return ($inferior + $superior) / 2;
    }
}
