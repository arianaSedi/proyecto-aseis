<?php

namespace App\Http\Controllers\Economia;

use App\Http\Controllers\Controller;
use App\Services\FlujosAnuales;
use App\Support\ReglasEconomicas;
use App\Support\OfertasEconomicas;
use Illuminate\Http\Request;

class ImpuestosController extends Controller
{
    public function index(Request $request)
    {
        $parametros = ReglasEconomicas::validar($request, [
            'metodo' => 'nullable|in:linea_recta,suma_digitos',
            'impuesto' => 'nullable|numeric|decimal:0,4|min:0|max:100',
            'tmar' => 'nullable|numeric|decimal:0,4|min:0|max:1000',
        ]);

        // Parámetros de evaluación
        $tasaImpuesto = (float) ($parametros['impuesto'] ?? 0) / 100;
        $tmar = (float) ($parametros['tmar'] ?? 10) / 100;
        $metodo = ($parametros['metodo'] ?? 'linea_recta');

        $json = $request->boolean('json') || $request->prefers(['application/json', 'text/html']) !== 'text/html';
        $cotizaciones = OfertasEconomicas::registradas();
        $seleccionada = OfertasEconomicas::seleccionar($request, $cotizaciones);
        if (! $seleccionada) {
            return OfertasEconomicas::sinSeleccion($request, $json);
        }

        $inversion = $seleccionada->inversion;
        $salvamento = $seleccionada->salvamento;
        $n = $seleccionada->vida_util;
        $ingresos = $seleccionada->ingresos_anuales;
        $egresos = $seleccionada->costos_anuales;

        abort_if($n <= 0, 422, 'La vida útil debe ser positiva.');

        $baseDepreciable = $inversion - $salvamento;
        $sda = $n * ($n + 1) / 2;

        $tabla = [];
        $flujos = [0 => -$inversion];
        $flujosAntes = [0 => -$inversion];

        $depreciacionAcumulada = 0;
        $escudoFiscalTotal = 0;

        for ($anio = 1; $anio <= $n; $anio++) {

            // Calcular depreciación
            if ($metodo === 'linea_recta') {
                $depreciacion = $baseDepreciable / $n;
            } else {
                $depreciacion = (($n - $anio + 1) / $sda)
                    * $baseDepreciable;
            }

            $depreciacionAcumulada += $depreciacion;

            $valorLibros = $inversion
                - $depreciacionAcumulada;

            // Utilidad antes de impuestos
            $uai = $ingresos - $egresos - $depreciacion;

            // Impuesto sobre utilidad positiva
            $impuesto = max(0, $uai) * $tasaImpuesto;

            // Utilidad después de impuestos
            $udi = $uai - $impuesto;

            // Flujo neto de efectivo
            $fne = $udi + $depreciacion;

            // Escudo fiscal efectivo
            $impuestoSinDepreciacion =
                max(0, $ingresos - $egresos) * $tasaImpuesto;

            $escudoFiscal = $impuestoSinDepreciacion - $impuesto;

            $escudoFiscalTotal += $escudoFiscal;

            // Valor de salvamento en el último año
            $vs = 0;
            $impuestoSalvamento = 0;

            if ($anio === $n) {
                $vs = $salvamento;

                $gananciaVenta = $vs - $valorLibros;

                $impuestoSalvamento =
                    max(0, $gananciaVenta) * $tasaImpuesto;

                $fne += $vs - $impuestoSalvamento;
            }

            $flujos[$anio] = $fne;

            $flujosAntes[$anio] =
                $ingresos - $egresos + $vs;

            // Guardar fila de resultados
            $tabla[] = [
                'anio' => $anio,
                'ingresos' => $ingresos,
                'egresos' => $egresos,
                'depreciacion' => $depreciacion,
                'uai' => $uai,
                'impuesto' => $impuesto,
                'udi' => $udi,
                'salvamento' => $vs,
                'impuesto_salvamento' => $impuestoSalvamento,
                'escudo_fiscal' => $escudoFiscal,
                'valor_libros' => $valorLibros,
                'fne' => $fne,
                'valor_presente' => $fne / pow(1 + $tmar, $anio),
            ];
        }

        // Indicadores antes y después de impuestos
        $indicadoresAntes = $this->evaluar(
            $flujosAntes,
            $tmar,
            $n
        );

        $indicadores = $this->evaluar(
            $flujos,
            $tmar,
            $n
        );

        $datos = [
            'cotizaciones' => $cotizaciones,
            'seleccionada' => $seleccionada,
            'metodo' => $metodo,
            'tasaImpuesto' => $tasaImpuesto,
            'tmar' => $tmar,
            'tabla' => $tabla,
            'flujos' => $flujos,
            'flujosAntes' => $flujosAntes,
            'indicadores' => $indicadores,
            'indicadoresAntes' => $indicadoresAntes,
            'escudoFiscalTotal' => $escudoFiscalTotal,
            'fuenteImpuesto' => $request->filled('impuesto') ? 'Introducida por el usuario' : 'Predeterminada de simulación',
            'fuenteTmar' => $request->filled('tmar') ? 'Introducida por el usuario' : 'Predeterminada de simulación',
            'supuestos' => 'Tasas en fracción por año. Impuesto sobre utilidad positiva, con salvamento al finalizar la vida útil.',
        ];

        if ($json) {
            return response()->json(
                $datos,
                200,
                [],
                JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE
            );
        }

        return view('economia.escenario', $datos + ['modulo' => 'impuestos']);
    }

    private function evaluar(
        array $flujos,
        float $tmar,
        int $n
    ): array {

        $vpn = FlujosAnuales::vpn($flujos, $tmar);

        $tir = FlujosAnuales::tir($flujos);

        $factorAP = $tmar == 0
            ? 1 / $n
            : $tmar / (1 - pow(1 + $tmar, -$n));

        $caue = -$vpn * $factorAP;

        return [
            'vpn' => $vpn,
            'tir' => $tir,
            'caue' => $caue,
            'aceptable' => $vpn >= 0,
        ];
    }
}