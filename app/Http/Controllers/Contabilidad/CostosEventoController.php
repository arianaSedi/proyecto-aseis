<?php

namespace App\Http\Controllers\Contabilidad;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class CostosEventoController extends Controller
{
    public function index()
    {
        $fuente = DB::table('contable_fuentes')->where('codigo', 'bloque-b')->first();
        $referencias = $fuente ? json_decode($fuente->datos, true, flags: JSON_THROW_ON_ERROR)['eventos'] : [];

        return view('contabilidad.eventos', [
            'eventos' => DB::table('contable_eventos')->orderByDesc('fecha')->orderByDesc('id')->paginate(20),
            'referencias' => $referencias,
        ]);
    }

    public function guardar(Request $request)
    {
        $datos = $request->validate([
            'fecha' => ['required', 'date_format:Y-m-d'],
            'nombre' => ['required', 'string', 'max:120', Rule::unique('contable_eventos')->where('fecha', $request->input('fecha'))],
            'descripcion' => ['nullable', 'string', 'max:1000'],
        ]);
        $evento = DB::table('contable_eventos')->insertGetId($datos + [
            'usuario_id' => $request->user()->id, 'created_at' => now(), 'updated_at' => now(),
        ]);

        return to_route('costos.evento', $evento)->with('ok', 'Evento registrado.');
    }

    public function evento(int $evento)
    {
        $registro = DB::table('contable_eventos')->find($evento);
        abort_unless($registro, 404);
        $hasta = request()->query('hasta', now()->toDateString());
        abort_if(validator(['hasta' => $hasta], ['hasta' => ['required', 'date_format:Y-m-d']])->fails(), 422, 'Indica una fecha de corte válida.');

        $cuentas = DB::table('contable_partidas as p')
            ->join('contable_asientos as a', 'a.id', '=', 'p.asiento_id')
            ->join('contable_cuentas as c', 'c.id', '=', 'p.cuenta_id')
            ->where('a.evento_id', $evento)->where('a.fecha', '<=', $hasta)
            ->whereIn('c.clase', ['ingreso', 'gasto'])
            ->select('c.codigo', 'c.nombre', 'c.clase')
            ->selectRaw('SUM(CASE WHEN p.lado = \'D\' THEN p.centavos ELSE -CAST(p.centavos AS '.(DB::getDriverName() === 'mysql' ? 'SIGNED' : 'BIGINT').') END) as neto')
            ->groupBy('c.codigo', 'c.nombre', 'c.clase')->orderBy('c.codigo')->get();

        return view('contabilidad.evento', [
            'evento' => $registro, 'cuentas' => $cuentas, 'hasta' => $hasta,
            'ingresos' => -$cuentas->where('clase', 'ingreso')->sum('neto'),
            'costos' => $cuentas->where('clase', 'gasto')->sum('neto'),
        ]);
    }
}
