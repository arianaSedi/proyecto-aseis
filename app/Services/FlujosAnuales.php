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

        if (array_sum($flujos) == 0) {
            return 0.0;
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

    public static function evaluar(
        float $inversion,
        int $n,
        float $salvamento,
        float $ingresos,
        float $costos,
        float $tmar
    ): array {

        // Flujo neto de efectivo anual
        $fne = $ingresos - $costos;

        // Construcción del flujo de efectivo
        $flujos = [
            0 => -$inversion
        ];

        for ($t = 1; $t <= $n; $t++) {
            $flujos[$t] = $fne;

            if ($t === $n) {
                $flujos[$t] += $salvamento;
            }
        }

        // Factores de equivalencia
        $pa = $tmar == 0
            ? $n
            : (1 - pow(1 + $tmar, -$n)) / $tmar;

        $pf = 1 / pow(1 + $tmar, $n);

        // Valor presente neto
        $vpn = self::vpn($flujos, $tmar);

        // Tasa interna de retorno
        $tir = self::tir($flujos);

        // Costo anual uniforme equivalente neto
        $caue = -$vpn / $pa;

        // Relación beneficio/costo
        $vpBeneficios = $ingresos * $pa;

        $vpCostos = $inversion
            + ($costos * $pa)
            - ($salvamento * $pf);

        $bc = $vpCostos > 0
            ? $vpBeneficios / $vpCostos
            : null;

        // Recuperación simple de la inversión
        $recuperacion = $fne > 0
            ? $inversion / $fne
            : null;

        return [
            'flujos' => $flujos,
            'vpn' => $vpn,
            'tir' => $tir,
            'caue' => $caue,
            'bc' => $bc,
            'recuperacion' => $recuperacion,
        ];
    }
}
