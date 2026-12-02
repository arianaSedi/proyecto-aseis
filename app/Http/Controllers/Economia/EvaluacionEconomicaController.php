<?php

namespace App\Http\Controllers\Economia;

use App\Http\Controllers\Controller;
use App\Services\FlujosAnuales;
use App\Services\AnalisisEconomico;
use App\Services\Depreciacion;
use App\Support\OfertasEconomicas;
use App\Support\ReglasEconomicas;
use Illuminate\Http\Request;

class EvaluacionEconomicaController extends Controller
{
    public function index(Request $request)
    {
        $parametros = ReglasEconomicas::validar($request, [
            'tmar' => 'nullable|numeric|decimal:0,4|min:0|max:1000',
        ]);

        $tmar = (float) ($parametros['tmar'] ?? config('economia.tmar')) / 100;

        $ofertas = OfertasEconomicas::registradas();

        $filtrada = $request->query->has('cotizacion');

        if ($filtrada) {

            $seleccion = OfertasEconomicas::seleccionar(
                $request,
                $ofertas
            );

            if (! $seleccion) {
                return OfertasEconomicas::sinSeleccion($request);
            }

            $ofertas = collect([$seleccion]);
        }

        // Evaluación económica de cada cotización.
        $resultados = $ofertas->map(
            fn ($c) => (object) (
                (array) $c + FlujosAnuales::evaluar(
                    $c->inversion,
                    $c->vida_util,
                    $c->salvamento,
                    $c->ingresos_anuales,
                    $c->costos_anuales,
                    $tmar
                )
            )
        );

        // Análisis de sensibilidad por cotización.
        $sensibilidad = [];

        foreach ($ofertas as $oferta) {

            $sensibilidad[] = [
                'alternativa' => $oferta->alternativa,
                'codigo' => $oferta->codigo,
                'proveedor' => $oferta->proveedor,

                'escenarios' =>
                    AnalisisEconomico::sensibilidad(
                        $oferta,
                        $tmar
                    ),

                'tasas' =>
                    AnalisisEconomico::sensibilidadTmar(
                        $oferta,
                        $tmar
                    ),
            ];
        }

        // Análisis incremental entre cotizaciones
        // pertenecientes a la misma alternativa.
        $incrementales = [];

        $grupos = $ofertas->groupBy('alternativa');

        foreach ($grupos as $alternativa => $grupo) {

            $cotizaciones = $grupo
                ->sortBy('inversion')
                ->values();

            $cantidad = $cotizaciones->count();

            for ($i = 0; $i < $cantidad; $i++) {

                for ($j = $i + 1; $j < $cantidad; $j++) {

                    $incrementales[] = [
                        'alternativa' => $alternativa,

                        'resultado' =>
                            AnalisisEconomico::incremental(
                                $cotizaciones[$i],
                                $cotizaciones[$j],
                                $tmar
                            ),
                    ];
                }
            }
        }

        // Cotización con mayor VPN.
        $mejor = $resultados
            ->sortByDesc('vpn')
            ->first();

        $recomendacion = null;

        if ($mejor && $mejor->vpn >= 0) {
            $recomendacion = $mejor;
        }

        $datos = [
            'tmar' => $tmar,

            'fuenteTmar' => $request->filled('tmar')
                ? 'Introducida por el usuario'
                : config('economia.fuente_tmar'),

            'resultados' => $resultados,
            'filtrada' => $filtrada,

            'sensibilidad' => $sensibilidad,
            'incrementales' => $incrementales,
            'recomendacion' => $recomendacion,

            'supuestosSensibilidad' =>
                'Escenarios académicos con variaciones de ±20 % en ingresos y costos, y ±5 puntos porcentuales en la TMAR.',

            'supuestosIncremental' =>
                'Comparación entre cotizaciones de una misma alternativa y con igual vida útil. Se debe confirmar su equivalencia funcional.',
        ];

        // Permitir consultar los cálculos completos en JSON.
        if ($request->boolean('json')) {

            return response()->json(
                $datos,
                200,
                [],
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            );
        }

        return view('evaluacion.index', $datos);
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
                    $num($r->costos_anuales), $r->fuente_supuestos ?? '', $num($r->fne_anual), $num($r->vpn),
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