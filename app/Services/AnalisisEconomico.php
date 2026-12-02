<?php

namespace App\Services;


use App\Services\Depreciacion;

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

    
    /**
     * Reporte exportable (CSV que se abre en Excel) con la comparación
     * de cotizaciones y las tablas de depreciación por los dos métodos.
     */
    public function exportar(Request $request)
    {
        $parametros = ReglasEconomicas::validar($request, [
            'tmar' => 'nullable|numeric|decimal:0,4|min:0|max:1000',
        ]);
        $tmar = (float) ($parametros['tmar'] ?? config('economia.tmar')) / 100;
        $fuenteTmar = $request->filled('tmar') ? 'Introducida por el usuario' : config('economia.fuente_tmar');

        $resultados = OfertasEconomicas::registradas()->map(fn ($c) => (object) ((array) $c + FlujosAnuales::evaluar(
            $c->inversion, $c->vida_util, $c->salvamento, $c->ingresos_anuales, $c->costos_anuales, $tmar
        )));
        $mejor = $resultados->sortByDesc('vpn')->first();

        $nombre = 'evaluacion-economica-'.now()->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($resultados, $mejor, $tmar, $fuenteTmar) {
            $salida = fopen('php://output', 'w');
            fwrite($salida, "\xEF\xBB\xBF"); // BOM para que Excel lea bien las tildes
            $fila = fn (array $datos) => fputcsv($salida, $datos, ',', '"', '');
            $num = fn ($v, $d = 2) => $v === null ? 'Indeterminado' : round($v, $d);

            $fila(['ASEIS · Evaluación económica de alternativas']);
            $fila(['Generado', now()->format('Y-m-d H:i')]);
            $fila(['TMAR (%)', round($tmar * 100, 4), 'Fuente', $fuenteTmar]);
            $fila([]);

            $fila(['Alternativa', 'Cotización', 'Proveedor', 'Equipo', 'Tipo de fuente', 'Condición',
                'Inversión (P)', 'Salvamento (S)', 'Vida útil (años)', 'Ingreso anual (I)', 'Costo anual (C)',
                'Fuente de los supuestos', 'Flujo neto anual', 'VPN', 'TIR (%)', 'CAUE', 'B/C', 'Decisión']);
            foreach ($resultados as $r) {
                $fila([$r->alternativa, $r->codigo, $r->proveedor, $r->nombre, $r->fuente, $r->condicion,
                    $num($r->inversion), $num($r->salvamento), $r->vida_util, $num($r->ingresos_anuales),
                    $num($r->costos_anuales), $r->fuente_supuestos, $num($r->fne_anual), $num($r->vpn),
                    $r->tir === null ? 'Indeterminada' : round($r->tir * 100, 4),
                    $num($r->caue), $num($r->bc, 4), $r->vpn >= 0 ? 'Aceptable' : 'No aceptable']);
            }
            $fila([]);
            $fila(['Recomendación', $mejor && $mejor->vpn >= 0
                ? "{$mejor->codigo} ({$mejor->proveedor}) con el mayor VPN"
                : 'Ninguna cotización alcanza la TMAR']);

            foreach ($resultados as $r) {
                $fila([]);
                $fila(["Depreciación de {$r->codigo}", 'P = '.$num($r->inversion), 'S = '.$num($r->salvamento), "n = {$r->vida_util}"]);
                $fila(['Método', 'Año', 'Fracción', 'Depreciación', 'Acumulada', 'Valor en libros']);
                foreach (Depreciacion::tablas($r->inversion, $r->salvamento, $r->vida_util) as $metodo => $tabla) {
                    foreach ($tabla as $t) {
                        $fila([Depreciacion::METODOS[$metodo], $t['anio'], $t['fraccion'] ?? '',
                            $num($t['depreciacion']), $num($t['acumulada']), $num($t['valor_libros'])]);
                    }
                }
            }
            fclose($salida);
        }, $nombre, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
