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

            // Interpretación del valor presente neto.
        $interpretacionVpn = match (true) {
            $vpn > 0 => 'Inversión económicamente rentable',
            $vpn < 0 => 'Inversión económicamente no rentable',
            default => 'Inversión en punto de equilibrio',
        };

        // Interpretación de la tasa interna de retorno.
        $interpretacionTir = match (true) {
            $tir === null => 'TIR indeterminada',
            abs($tir - $tmar) < 1e-8 => 'TIR igual a la TMAR',
            $tir > $tmar => 'TIR superior a la TMAR',
            default => 'TIR inferior a la TMAR',
        };

        // Interpretación de la relación beneficio/costo.
        $interpretacionBc = match (true) {
            $bc === null => 'Relación B/C indeterminada',
            abs($bc - 1) < 1e-8 => 'Beneficios iguales a los costos',
            $bc > 1 => 'Beneficios superiores a los costos',
            default => 'Costos superiores a los beneficios',
        };

        // Recuperación simple considerando el horizonte
        // y el valor de salvamento al finalizar la vida útil.
        $acumulado = -$inversion;
        $recuperacionHorizonte = null;

        for ($anio = 1; $anio <= $n; $anio++) {
            $saldoAnterior = $acumulado;
            $acumulado += $fne;

            if ($acumulado >= 0 && $fne > 0) {
                $recuperacionHorizonte = ($anio - 1)
                    + (-$saldoAnterior / $fne);

                break;
            }

            if ($anio === $n) {
                $acumulado += $salvamento;

                if ($acumulado >= 0) {
                    $recuperacionHorizonte = (float) $n;
                }
            }
        }

        $interpretacionRecuperacion = $recuperacionHorizonte !== null
            ? 'Recupera la inversión dentro de su vida útil'
            : 'No recupera la inversión dentro de su vida útil';

        // Valor anual equivalente desde la perspectiva
        // de los beneficios netos.
        $vae = $vpn / $pa;

        return [
            'flujos' => $flujos,
            'vpn' => $vpn,
            'tir' => $tir,
            'caue' => $caue,
            'bc' => $bc,
            'recuperacion' => $recuperacion,

            // Indicadores complementarios.
            'vae' => $vae,
            'fne_anual' => $fne,
            'vp_beneficios' => $vpBeneficios,
            'vp_costos' => $vpCostos,
            'recuperacion_horizonte' => $recuperacionHorizonte,

            // Interpretaciones económicas.
            'interpretacion_vpn' => $interpretacionVpn,
            'interpretacion_tir' => $interpretacionTir,
            'interpretacion_bc' => $interpretacionBc,
            'interpretacion_recuperacion' => $interpretacionRecuperacion,
        ];
    }
}
