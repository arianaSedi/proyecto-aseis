<?php

namespace App\Http\Controllers\Contabilidad;

use App\Http\Controllers\Controller;
use App\Services\LibroContable;
use App\Services\ReportesContables;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ReportesController extends Controller
{
    public function mostrar(Request $request, string $reporte, ReportesContables $reportes)
    {
        $hasta = $request->input('hasta', now()->toDateString());
        $desde = $request->input('desde', is_string($hasta) ? substr($hasta, 0, 4).'-01-01' : '');
        $filtros = validator(['desde' => $desde, 'hasta' => $hasta, 'cuenta' => $request->query('cuenta')], [
            'desde' => ['required', 'date_format:Y-m-d', 'before_or_equal:hasta'],
            'hasta' => ['required', 'date_format:Y-m-d'],
            'cuenta' => ['nullable', 'integer', 'exists:contable_cuentas,id'],
        ]);
        abort_if($filtros->fails(), 422, 'Indica un periodo válido y una cuenta del catálogo.');

        $hoja = $reportes->hoja($desde, $hasta);
        $cuentas = DB::table('contable_cuentas')->orderBy('codigo')->get();
        $cuenta = $cuentas->firstWhere('id', $request->integer('cuenta')) ?? $hoja->first() ?? $cuentas->first();
        $datos = [
            'desde' => $desde, 'hasta' => $hasta, 'hoja' => $hoja, 'cuentas' => $cuentas,
            'cuenta' => $cuenta, 'clases' => LibroContable::CLASES,
        ];
        if ($reporte === 'mayor' && $cuenta) {
            $datos['saldo'] = $hoja->firstWhere('id', $cuenta->id);
            $datos['partidas'] = $reportes->partidas($cuenta->id, $desde, $hasta);
        }
        if ($reporte === 'estados') {
            $datos += $reportes->estados($hoja);
        }

        return view('contabilidad.'.$reporte, $datos);
    }

    public function caja()
    {
        $fuente = DB::table('contable_fuentes')->where('codigo', 'bloque-b')->first();
        $movimientos = DB::table('contable_caja')->where('fuente', 'bloque-b')->orderBy('fecha')->orderBy('id')->get();
        $datos = $fuente ? json_decode($fuente->datos, true, flags: JSON_THROW_ON_ERROR) : null;

        return view('contabilidad.caja', [
            'fuente' => $fuente,
            'datos' => $datos,
            'movimientos' => $movimientos,
            'entradas' => $movimientos->where('centavos', '>', 0)->sum('centavos'),
            'salidas' => -$movimientos->where('centavos', '<', 0)->sum('centavos'),
        ]);
    }
}
