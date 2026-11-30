<?php

namespace App\Http\Controllers\Economia;

use App\Http\Controllers\Controller;
use App\Services\FlujosAnuales;
use App\Support\ReglasEconomicas;
use App\Models\Alternativa;
use Illuminate\Http\Request;

class EvaluacionEconomicaController extends Controller
{
    public function index(Request $request)
    {
        $parametros = ReglasEconomicas::validar($request, [
            'tmar' => 'nullable|numeric|decimal:0,4|min:0|max:1000',
        ]);

        $tmar = (float) ($parametros['tmar'] ?? 10) / 100;

        $alternativas = Alternativa::with('cotizaciones')
            ->orderBy('codigo')
            ->get();

        $resultados = $alternativas->flatMap(function ($alternativa) use ($tmar) {

            return $alternativa->cotizaciones->map(function ($cotizacion) use ($alternativa, $tmar) {

                $inversion = (float) $cotizacion->monto;
                $vidaUtil = (int) $alternativa->vida_util;
                $ingresos = (float) $alternativa->ingresos_anuales;
                $costos = (float) $alternativa->costos_anuales;

                $salvamento = $inversion *
                    $alternativa->porcentaje_salvamento / 100;

                $indicadores = $this->evaluar(
                    $inversion,
                    $vidaUtil,
                    $salvamento,
                    $ingresos,
                    $costos,
                    $tmar
                );

                return (object) ([
                    'codigo' => $cotizacion->codigo,
                    'alternativa' => $alternativa->codigo,
                    'nombre' => $cotizacion->descripcion,
                    'proveedor' => $cotizacion->proveedor,
                    'fuente' => \App\Models\Cotizacion::TIPOS_FUENTE[$cotizacion->tipo_fuente] ?? $cotizacion->tipo_fuente,
                    'condicion' => $cotizacion->condicion,
                    'inversion' => $inversion,
                    'salvamento' => $salvamento,
                    'vida_util' => $vidaUtil,
                    'costos_anuales' => $costos,
                    'ingresos_anuales' => $ingresos,
                ] + $indicadores);
            });

        })->values();

        return view('evaluacion.index', [
            'tmar' => $tmar,
            'fuenteTmar' => $request->filled('tmar') ? 'Introducida por el usuario' : 'Predeterminada de simulación',
            'resultados' => $resultados,
        ]);
    }

    private function evaluar(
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
        $vpn = FlujosAnuales::vpn($flujos, $tmar);

        // Tasa interna de retorno
        $tir = FlujosAnuales::tir($flujos);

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
