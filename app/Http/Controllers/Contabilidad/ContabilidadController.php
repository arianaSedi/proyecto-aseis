<?php

namespace App\Http\Controllers\Contabilidad;

use App\Http\Controllers\Controller;
use App\Services\CierreContable;
use App\Services\LibroContable;
use App\Support\DineroContable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Throwable;

class ContabilidadController extends Controller
{
    public function index()
    {
        return view('contabilidad.index', [
            'asientos' => DB::table('contable_asientos')->orderByDesc('fecha')->orderByDesc('id')->paginate(20),
            'tipos' => LibroContable::TIPOS,
        ]);
    }

    public function catalogo()
    {
        return view('contabilidad.catalogo', [
            'cuentas' => DB::table('contable_cuentas')->orderBy('codigo')->get(),
            'clases' => LibroContable::CLASES,
        ]);
    }

    public function guardarCuenta(Request $request)
    {
        $cuenta = $request->validate([
            'codigo' => ['required', 'string', 'max:20', 'alpha_dash:ascii', 'unique:contable_cuentas'],
            'nombre' => ['required', 'string', 'max:120'],
            'clase' => ['required', Rule::in(array_keys(LibroContable::CLASES))],
            'naturaleza' => ['required', Rule::in(['D', 'H'])],
        ]);
        DB::table('contable_cuentas')->insert($cuenta);

        return to_route('contabilidad.catalogo')->with('ok', 'Cuenta agregada al catálogo.');
    }

    public function crear(Request $request, CierreContable $cierres)
    {
        $evento = $request->integer('evento');
        $caja = $request->integer('movimiento');

        return view('contabilidad.crear', [
            'cuentas' => DB::table('contable_cuentas')->orderBy('codigo')->get(),
            'eventos' => Gate::allows('costos.ver')
                ? DB::table('contable_eventos')->orderByDesc('fecha')->orderBy('nombre')->get() : collect(),
            'caja' => DB::table('contable_caja')->whereNull('asiento_id')->orderByDesc('fecha')->orderBy('referencia')->get(),
            'medio' => LibroContable::MEDIOS,
            'tipos' => collect(LibroContable::TIPOS)->except('reversion'),
            'eventoElegido' => $evento,
            'cajaElegida' => $caja,
            'primeraFechaAbierta' => $cierres->primeraFechaAbierta(),
        ]);
    }

    public function guardar(Request $request, LibroContable $libro)
    {
        $datos = $request->validate([
            'clave' => ['required', 'uuid'],
            'fecha' => ['required', 'date_format:Y-m-d'],
            'tipo' => ['required', Rule::in(['apertura', 'movimiento', 'ajuste'])],
            'concepto' => ['required', 'string', 'max:255'],
            'referencia' => ['nullable', 'string', 'max:120'],
            'medio' => ['nullable', Rule::in(array_keys(LibroContable::MEDIOS))],
            'responsable' => ['nullable', 'string', 'max:120'],
            'evento_id' => ['nullable', 'integer', 'exists:contable_eventos,id'],
            'caja_id' => ['nullable', 'integer', 'exists:contable_caja,id'],
            'evidencia' => ['nullable', File::types(['pdf', 'jpg', 'jpeg', 'png', 'webp'])->max('10mb')],
            'partidas' => ['required', 'array', 'list', 'min:2', 'max:24'],
            'partidas.*' => ['required', 'array:cuenta_id,lado,importe'],
            'partidas.*.cuenta_id' => ['required', 'integer', 'exists:contable_cuentas,id'],
            'partidas.*.lado' => ['required', Rule::in(['D', 'H'])],
            'partidas.*.importe' => ['required', DineroContable::REGLA],
        ]);
        if (isset($datos['evento_id'])) {
            Gate::authorize('costos.ver');
        }
        $archivo = $request->file('evidencia');
        if ($archivo) {
            $datos['archivo'] = Storage::disk('local')->putFile('contabilidad/evidencias', $archivo);
            abort_unless($datos['archivo'], 500, 'No se pudo guardar la evidencia.');
            $datos['nombre_archivo'] = mb_substr($archivo->getClientOriginalName(), 0, 255);
        }
        try {
            $id = $libro->registrar($datos, $request->user()->id);
        } catch (Throwable $error) {
            if ($archivo) {
                Storage::disk('local')->delete($datos['archivo']);
            }
            throw $error;
        }
        if ($archivo && DB::table('contable_asientos')->where('id', $id)->value('archivo') !== $datos['archivo']) {
            Storage::disk('local')->delete($datos['archivo']);
        }

        return to_route('contabilidad.asiento', $id)->with('ok', 'Asiento registrado.');
    }

    public function asiento(int $asiento, CierreContable $cierres)
    {
        $registro = $this->buscar($asiento);
        $evento = Gate::allows('costos.ver') && $registro->evento_id
            ? DB::table('contable_eventos')->find($registro->evento_id) : null;

        return view('contabilidad.asiento', [
            'asiento' => $registro,
            'partidas' => DB::table('contable_partidas as p')->join('contable_cuentas as c', 'c.id', '=', 'p.cuenta_id')
                ->where('p.asiento_id', $asiento)->orderBy('p.id')->get(['c.codigo', 'c.nombre', 'p.lado', 'p.centavos']),
            'caja' => DB::table('contable_caja')->where('asiento_id', $asiento)->first(),
            'reversion' => DB::table('contable_asientos')->where('reversion_de', $asiento)->value('id'),
            'evento' => $evento,
            'tipos' => LibroContable::TIPOS,
            'medios' => LibroContable::MEDIOS,
            'primeraFechaAbierta' => $cierres->primeraFechaAbierta(),
        ]);
    }

    public function revertir(Request $request, int $asiento, LibroContable $libro)
    {
        $datos = $request->validate(['fecha' => ['required', 'date_format:Y-m-d'], 'motivo' => ['required', 'string', 'max:255']]);
        $id = $libro->revertir($asiento, $datos['fecha'], $datos['motivo'], $request->user()->id);

        return to_route('contabilidad.asiento', $id)->with('ok', 'Reversión registrada.');
    }

    public function evidencia(int $asiento)
    {
        $registro = $this->buscar($asiento);
        $disco = Storage::disk('local');
        abort_unless($registro->archivo && $disco->exists($registro->archivo), 404);

        return $disco->download($registro->archivo, $registro->nombre_archivo, ['Cache-Control' => 'private, no-store']);
    }

    private function buscar(int $id): object
    {
        $asiento = DB::table('contable_asientos as a')->join('users as u', 'u.id', '=', 'a.usuario_id')
            ->where('a.id', $id)->first(['a.*', 'u.name as registrado_por']);
        abort_unless($asiento, 404);

        return $asiento;
    }
}
