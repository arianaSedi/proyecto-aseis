<?php

namespace App\Http\Controllers\Contabilidad;

use App\Http\Controllers\Controller;
use App\Services\CierreContable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class CierreContableController extends Controller
{
    public function index()
    {
        $historial = DB::table('contable_cierres as cierre')
            ->join('users as responsable', 'responsable.id', '=', 'cierre.cerrado_por')
            ->leftJoin('users as revisor', 'revisor.id', '=', 'cierre.reabierto_por')
            ->select('cierre.*', 'responsable.name as responsable', 'revisor.name as revisor');

        return view('contabilidad.cierres', [
            'vigente' => (clone $historial)->whereNull('cierre.reabierto_en')->orderByDesc('cierre.fecha_corte')->first(),
            'historial' => $historial->orderByDesc('cierre.id')->paginate(20),
            'ultimoMes' => now()->subMonthNoOverflow()->format('Y-m'),
        ]);
    }

    public function cerrar(Request $request, CierreContable $cierres)
    {
        $datos = $request->validate([
            'mes' => ['required', 'date_format:Y-m'],
            'nota' => ['nullable', 'string', 'max:500'],
        ]);
        $cierres->cerrar($datos['mes'], $request->user()->id, $datos['nota'] ?? null);

        return to_route('contabilidad.cierres')->with('ok', 'Cierre mensual registrado.');
    }

    public function reabrir(Request $request, CierreContable $cierres, int $cierre)
    {
        $datos = $request->validate(['motivo' => ['required', 'string', 'max:500']]);
        $cierres->reabrir($cierre, $request->user()->id, $datos['motivo']);

        return to_route('contabilidad.cierres')->with('ok', 'Corte reabierto.');
    }
}
