<?php

namespace App\Http\Controllers\Economia;

use App\Http\Controllers\Controller;
use App\Services\FlujosAnuales;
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
            $seleccion = OfertasEconomicas::seleccionar($request, $ofertas);
            if (! $seleccion) {
                return OfertasEconomicas::sinSeleccion($request);
            }
            $ofertas = collect([$seleccion]);
        }
        $resultados = $ofertas->map(fn ($c) => (object) ((array) $c + FlujosAnuales::evaluar(
            $c->inversion, $c->vida_util, $c->salvamento, $c->ingresos_anuales, $c->costos_anuales, $tmar
        )));

        return view('evaluacion.index', [
            'tmar' => $tmar,
            'fuenteTmar' => $request->filled('tmar') ? 'Introducida por el usuario' : 'Predeterminada de simulación',
            'resultados' => $resultados,
            'filtrada' => $filtrada,
        ]);
    }
}
