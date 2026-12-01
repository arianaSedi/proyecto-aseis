<?php

namespace App\Http\Controllers;

use App\Models\Alternativa;
use App\Models\Cotizacion;
use App\Support\NavegacionEconomica;

class InicioController extends Controller
{
    public function __invoke()
    {
        $modulos = NavegacionEconomica::modulos();
        $indicadores = null;
        if (isset($modulos['alternativas.index'])) {
            $indicadores = [
                'alternativas' => Alternativa::count(),
                'cotizaciones' => Cotizacion::count(),
                'menor' => Cotizacion::orderBy('monto')->orderBy('codigo')->first(),
                'mayor' => Cotizacion::orderByDesc('monto')->orderBy('codigo')->first(),
                'resumen' => Alternativa::query()
                    ->whereHas('cotizaciones')
                    ->with(['cotizaciones' => fn ($consulta) => $consulta->orderBy('codigo')->limit(2)])
                    ->orderBy('codigo')
                    ->limit(2)
                    ->get(),
            ];
        }

        return view('inicio', compact('modulos', 'indicadores'));
    }
}
