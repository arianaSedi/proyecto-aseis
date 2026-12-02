<?php

namespace App\Http\Controllers\Economia;

use App\Http\Controllers\Controller;
use App\Services\Depreciacion;
use App\Support\OfertasEconomicas;
use Illuminate\Http\Request;

class DepreciacionController extends Controller
{
    public function index(Request $request)
    {
        $cotizaciones = OfertasEconomicas::registradas();
        $seleccionada = OfertasEconomicas::seleccionar($request, $cotizaciones);
        if (! $seleccionada) {
            return OfertasEconomicas::sinSeleccion($request);
        }

        // El cálculo está en el servicio App\Services\Depreciacion.
        $tablas = Depreciacion::tablas(
            $seleccionada->inversion,
            $seleccionada->salvamento,
            $seleccionada->vida_util
        );

        return view('depreciacion.index', [
            'cotizaciones' => $cotizaciones,
            'seleccionada' => $seleccionada,
            'tablas' => $tablas,
        ]);
    }
}