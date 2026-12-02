<?php

namespace App\Support;

use App\Models\Cotizacion;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

class OfertasEconomicas
{
    public static function registradas(): Collection
    {
        return Cotizacion::with('alternativa')->orderBy('codigo')->get()->map(function ($c) {
            $a = $c->alternativa;

            return (object) [
                'alternativa' => $a->codigo,
                'codigo' => $c->codigo,
                'nombre' => $c->descripcion,
                'proveedor' => $c->proveedor,
                'fuente' => Cotizacion::TIPOS_FUENTE[$c->tipo_fuente] ?? $c->tipo_fuente,
                'condicion' => $c->condicion,
                'inversion' => (float) $c->monto,
                'salvamento' => $c->monto * $a->porcentaje_salvamento / 100,
                'vida_util' => (int) $a->vida_util,
                'costos_anuales' => (float) $a->costos_anuales,
                'ingresos_anuales' => (float) $a->ingresos_anuales,
                'fuente_supuestos' => $a->fuente_supuestos,
            ];
        });
    }

    public static function seleccionar(Request $request, Collection $ofertas): ?object
    {
        if (! $request->query->has('cotizacion')) {
            return $ofertas->first();
        }

        $codigo = $request->query('cotizacion');
        if (! is_string($codigo) || $codigo === '') {
            return null;
        }

        return $ofertas->first(fn ($c) => mb_strtoupper($c->codigo) === mb_strtoupper($codigo));
    }

    public static function sinSeleccion(Request $request, bool $json = false)
    {
        $invalida = $request->query->has('cotizacion');
        $mensaje = $invalida ? 'La cotización solicitada no existe. Revisa el código.' : 'Todavía no hay cotizaciones registradas.';
        $estado = $invalida ? 422 : 200;

        return $json || $request->expectsJson() || $request->boolean('json')
            ? response()->json(['mensaje' => $mensaje, 'seleccionada' => null, 'tabla' => []], $estado)
            : response()->view('economia.sin-oferta', compact('mensaje'), $estado);
    }
}
