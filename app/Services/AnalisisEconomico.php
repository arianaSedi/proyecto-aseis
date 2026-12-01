<?php

namespace App\Services;

class AnalisisEconomico
{
    /**
     * Análisis de sensibilidad económica.
     */
    public static function sensibilidad(
        object $oferta,
        float $tmar
    ): array {

        $escenarios = [
            [
                'nombre' => 'Pesimista',
                'factor_ingresos' => 0.80,
                'factor_costos' => 1.20,
            ],
            [
                'nombre' => 'Base',
                'factor_ingresos' => 1.00,
                'factor_costos' => 1.00,
            ],
            [
                'nombre' => 'Optimista',
                'factor_ingresos' => 1.20,
                'factor_costos' => 0.80,
            ],
        ];

        $resultados = [];

        foreach ($escenarios as $escenario) {

            $ingresos = $oferta->ingresos_anuales
                * $escenario['factor_ingresos'];

            $costos = $oferta->costos_anuales
                * $escenario['factor_costos'];

            $evaluacion = FlujosAnuales::evaluar(
                $oferta->inversion,
                $oferta->vida_util,
                $oferta->salvamento,
                $ingresos,
                $costos,
                $tmar
            );

            $resultados[] = [
                'escenario' => $escenario['nombre'],
                'ingresos' => $ingresos,
                'costos' => $costos,
                'tmar' => $tmar,
                'fne' => $ingresos - $costos,
                'vpn' => $evaluacion['vpn'],
                'tir' => $evaluacion['tir'],
                'caue' => $evaluacion['caue'],
                'bc' => $evaluacion['bc'],
                'interpretacion' =>
                    $evaluacion['interpretacion_vpn'],
            ];
        }

        return $resultados;
    }

    /**
     * Sensibilidad ante cambios en la TMAR.
     */
    public static function sensibilidadTmar(
        object $oferta,
        float $tmar
    ): array {

        $tasas = [
            max(0, $tmar - 0.05),
            $tmar,
            $tmar + 0.05,
        ];

        $resultados = [];

        foreach ($tasas as $tasa) {

            $evaluacion = FlujosAnuales::evaluar(
                $oferta->inversion,
                $oferta->vida_util,
                $oferta->salvamento,
                $oferta->ingresos_anuales,
                $oferta->costos_anuales,
                $tasa
            );

            $resultados[] = [
                'tmar' => $tasa,
                'vpn' => $evaluacion['vpn'],
                'tir' => $evaluacion['tir'],
                'caue' => $evaluacion['caue'],
                'bc' => $evaluacion['bc'],
                'interpretacion' =>
                    $evaluacion['interpretacion_vpn'],
            ];
        }

        return $resultados;
    }

    /**
     * Comparación incremental entre dos cotizaciones
     * de una misma alternativa.
     */
    public static function incremental(
        object $primera,
        object $segunda,
        float $tmar
    ): array {

        // Ordenar de menor a mayor inversión.
        if ($primera->inversion > $segunda->inversion) {
            [$primera, $segunda] = [$segunda, $primera];
        }

        $base = [
            'cotizacion_menor' => $primera->codigo,
            'cotizacion_mayor' => $segunda->codigo,
            'inversion_menor' => $primera->inversion,
            'inversion_mayor' => $segunda->inversion,
            'tmar' => $tmar,
        ];

        // No comparar directamente proyectos diferentes.
        if ($primera->alternativa !== $segunda->alternativa) {
            return $base + [
                'aplicable' => false,
                'motivo' => 'Las cotizaciones pertenecen a alternativas diferentes.',
            ];
        }

        // Se requiere un horizonte común.
        if ($primera->vida_util !== $segunda->vida_util) {
            return $base + [
                'aplicable' => false,
                'motivo' => 'Las vidas útiles son diferentes.',
            ];
        }

        $evaluacionMenor = FlujosAnuales::evaluar(
            $primera->inversion,
            $primera->vida_util,
            $primera->salvamento,
            $primera->ingresos_anuales,
            $primera->costos_anuales,
            $tmar
        );

        $evaluacionMayor = FlujosAnuales::evaluar(
            $segunda->inversion,
            $segunda->vida_util,
            $segunda->salvamento,
            $segunda->ingresos_anuales,
            $segunda->costos_anuales,
            $tmar
        );

        $flujosIncrementales = [];

        foreach ($evaluacionMayor['flujos'] as $anio => $flujo) {
            $flujosIncrementales[$anio] =
                $flujo - $evaluacionMenor['flujos'][$anio];
        }

        $inversionIncremental =
            $segunda->inversion - $primera->inversion;

        $vpnIncremental = FlujosAnuales::vpn(
            $flujosIncrementales,
            $tmar
        );

        // Contar cambios de signo para evitar utilizar
        // la TIR convencional en flujos no convencionales.
        $signoAnterior = null;
        $cambiosSigno = 0;

        foreach ($flujosIncrementales as $flujo) {

            if (abs($flujo) < 1e-10) {
                continue;
            }

            $signo = $flujo > 0 ? 1 : -1;

            if (
                $signoAnterior !== null
                && $signo !== $signoAnterior
            ) {
                $cambiosSigno++;
            }

            $signoAnterior = $signo;
        }

        $tirIncremental = null;

        if (
            $inversionIncremental > 0
            && $cambiosSigno === 1
        ) {
            $tirIncremental = FlujosAnuales::tir(
                $flujosIncrementales
            );
        }

        // Selección mediante VPN a la TMAR establecida.
        if (
            $evaluacionMenor['vpn'] < 0
            && $evaluacionMayor['vpn'] < 0
        ) {
            $recomendada = 'Ninguna';

            $interpretacion =
                'Ninguna cotización resulta rentable a la TMAR utilizada.';

        } elseif ($vpnIncremental > 1e-8) {

            $recomendada = $segunda->codigo;

            $interpretacion =
                'La inversión adicional se justifica económicamente.';

        } elseif ($vpnIncremental < -1e-8) {

            $recomendada = $primera->codigo;

            $interpretacion =
                'La inversión adicional no se justifica económicamente.';

        } else {

            $recomendada = 'Indiferente';

            $interpretacion =
                'Ambas cotizaciones presentan un VPN equivalente.';
        }

        return $base + [
            'aplicable' => true,
            'inversion_incremental' => $inversionIncremental,
            'flujos_incrementales' => $flujosIncrementales,
            'vpn_menor' => $evaluacionMenor['vpn'],
            'vpn_mayor' => $evaluacionMayor['vpn'],
            'vpn_incremental' => $vpnIncremental,
            'tir_incremental' => $tirIncremental,
            'recomendada' => $recomendada,
            'interpretacion' => $interpretacion,
        ];
    }
}
