<?php

namespace App\Http\Controllers\Economia;

use App\Http\Controllers\Controller;
use App\Support\OfertasEconomicas;
use App\Support\ReglasEconomicas;
use Illuminate\Http\Request;

class ReemplazoController extends Controller
{
    public function index(Request $request)
    {
        $parametros = ReglasEconomicas::validar($request, [
            'tmar' => 'nullable|numeric|decimal:0,4|min:0|max:100',
            'costo_mantenimiento' => 'nullable|numeric|decimal:0,2|min:0|max:999999999999.99',
            'incremento_mantenimiento' => 'nullable|numeric|decimal:0,4|min:0|max:100',
            'perdida_valor' => 'nullable|numeric|decimal:0,4|min:0|max:100',
        ]);

        $tmar = (float) ($parametros['tmar'] ?? config('economia.tmar')) / 100;

        $json = $request->boolean('json') || $request->prefers(['application/json', 'text/html']) !== 'text/html';
        $cotizaciones = OfertasEconomicas::registradas();
        $seleccionada = OfertasEconomicas::seleccionar($request, $cotizaciones);
        if (! $seleccionada) {
            return OfertasEconomicas::sinSeleccion($request, $json);
        }

        $inversion = $seleccionada->inversion;
        $n = $seleccionada->vida_util;

        abort_if($n <= 0, 422, 'La vida útil debe ser positiva.');

        $mantenimiento = (float) ($parametros['costo_mantenimiento'] ?? $seleccionada->costos_anuales);

        $incremento = (float) ($parametros['incremento_mantenimiento'] ?? 20) / 100;

        $perdidaValor = (float) ($parametros['perdida_valor'] ?? 30) / 100;

        $tabla = [];
        $vpMantenimiento = 0;

        for ($anio = 1; $anio <= $n; $anio++) {

            // Costo de mantenimiento de cada año
            $costoAnual = $mantenimiento
                * pow(1 + $incremento, $anio - 1);

            // Valor de mercado estimado
            $valorMercado = $inversion
                * pow(1 - $perdidaValor, $anio);

            // Valor presente del mantenimiento
            $vpAnual = $costoAnual
                / pow(1 + $tmar, $anio);

            $vpMantenimiento += $vpAnual;

            // Valor presente del valor de mercado
            $vpMercado = $valorMercado
                / pow(1 + $tmar, $anio);

            // Valor presente de los costos
            $vpCostos = $inversion
                + $vpMantenimiento
                - $vpMercado;

            // Factor de recuperación de capital
            $factorAP = $tmar == 0
                ? 1 / $anio
                : $tmar / (1 - pow(1 + $tmar, -$anio));

            // Costo anual uniforme equivalente
            $caue = $vpCostos * $factorAP;

            $tabla[] = [
                'anio' => $anio,
                'mantenimiento' => $costoAnual,
                'valor_mercado' => $valorMercado,
                'vp_mantenimiento' => $vpAnual,
                'vp_mantenimiento_acumulado' => $vpMantenimiento,
                'vp_mercado' => $vpMercado,
                'vp_costos' => $vpCostos,
                'caue' => $caue,
            ];
        }

        // Encontrar el año con menor CAUE
        $optimo = collect($tabla)
            ->sortBy('caue')
            ->first();

        $datos = [
            'cotizaciones' => $cotizaciones,
            'seleccionada' => $seleccionada,
            'tmar' => $tmar,
            'mantenimiento' => $mantenimiento,
            'incremento' => $incremento,
            'perdidaValor' => $perdidaValor,
            'tabla' => $tabla,
            'vidaEconomica' => $optimo['anio'],
            'caueMinimo' => $optimo['caue'],
            'optimo' => $optimo,
            'origenParametros' => [
               'tmar' => $request->filled('tmar') ? 'Usuario' : config('economia.fuente_tmar'),
                'mantenimiento' => $request->filled('costo_mantenimiento') ? 'Usuario' : 'Costo anual de la alternativa',
                'incremento' => $request->filled('incremento_mantenimiento') ? 'Usuario' : 'Predeterminado de simulación',
                'perdidaValor' => $request->filled('perdida_valor') ? 'Usuario' : 'Predeterminada de simulación',
            ],
            'supuestos' => 'Tasas en fracción anual. Mantenimiento al cierre del año y reventa según pérdida anual de valor.',
            'fuenteDatos' => 'Valores estimados para simulación académica. Pendientes de validación con ASEIS.',
        ];

        if ($json) {
            return response()->json(
                $datos,
                200,
                [],
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            );
        }

        return view('economia.escenario', $datos + ['modulo' => 'reemplazo']);
    }
}