<?php

namespace App\Http\Controllers\Economia;

use App\Http\Controllers\Controller;
use App\Services\FlujosAnuales;
use App\Services\AnalisisEconomico;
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

        $tmar = (float) ($parametros['tmar'] ?? 10) / 100;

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
                : 'Predeterminada de simulación',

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
}

