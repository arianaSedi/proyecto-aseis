<?php

namespace App\Http\Controllers\Economia;

use App\Http\Controllers\Controller;
use App\Models\Alternativa;
use App\Models\Cotizacion;
use App\Services\Historial;
use App\Support\NavegacionEconomica;
use App\Support\ReglasEconomicas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CotizacionController extends Controller
{
    public function store(Request $request, Alternativa $alternativa)
    {
        $this->guardar($request, $alternativa->cotizaciones()->make());

        return redirect(NavegacionEconomica::volverAAlternativas($alternativa->id))
            ->with('ok', 'Cotización registrada correctamente.');
    }

    public function edit(Cotizacion $cotizacion)
    {
        return view('cotizaciones.edit', compact('cotizacion'));
    }

    public function update(Request $request, Cotizacion $cotizacion)
    {
        $this->guardar($request, $cotizacion);

        return redirect(NavegacionEconomica::volverAAlternativas($cotizacion->alternativa_id))
            ->with('ok', 'Cotización actualizada correctamente.');
    }

    private function guardar(Request $request, Cotizacion $cotizacion): void
    {
        if (is_string($request->input('codigo'))) {
            $request->merge(['codigo' => mb_strtoupper(trim($request->input('codigo')))]);
        }

        $requerido = $request->isMethod('patch') ? ['sometimes', 'required'] : ['required'];
        $codigoUnico = Rule::unique('cotizaciones', 'codigo');
        if ($cotizacion->exists) {
            $codigoUnico->ignore($cotizacion);
        }
        $datos = ReglasEconomicas::validar($request, [
            'codigo' => [...$requerido, 'string', 'max:20', $codigoUnico],
            'proveedor' => [...$requerido, 'string', 'max:255'],
            'descripcion' => [...$requerido, ...ReglasEconomicas::texto()],
            'monto' => [...$requerido, ...ReglasEconomicas::PRECIO],
            'tipo_fuente' => [...$requerido, Rule::in(array_keys(Cotizacion::TIPOS_FUENTE))],
            'fecha' => 'nullable|date_format:Y-m-d|after_or_equal:1000-01-01',
            'condicion' => ['nullable', ...ReglasEconomicas::texto()],
            'archivo' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|extensions:pdf,jpg,jpeg,png,webp|max:10240',
        ]);

        unset($datos['archivo']);
        if ($request->hasFile('archivo')) {
            $datos['archivo'] = $request->file('archivo')->store('evidencias/cotizaciones', 'local');
            if ($datos['archivo'] === false) {
                throw \Illuminate\Validation\ValidationException::withMessages(['archivo' => 'No se pudo guardar la evidencia. Vuelve a intentar la carga.']);
            }
        }

        try {
            $anterior = ReglasEconomicas::conCodigoUnico(fn () => DB::transaction(function () use ($cotizacion, $datos) {
                if ($cotizacion->exists) {
                    $cotizacion = Cotizacion::lockForUpdate()->findOrFail($cotizacion->id);
                }
                if (! $cotizacion->exists && ! Alternativa::whereKey($cotizacion->alternativa_id)->sharedLock()->first()) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['alternativa' => 'La alternativa ya no existe.']);
                }
                $anterior = $cotizacion->archivo;
                $cotizacion->fill($datos);
                if ($cotizacion->exists) {
                    Historial::importes($cotizacion);
                }
                $cotizacion->save();

                return $anterior;
            }));
        } catch (\Throwable $e) {
            if (isset($datos['archivo'])) {
                Storage::disk('local')->delete($datos['archivo']);
            }

            throw $e;
        }

        if ($anterior && isset($datos['archivo']) && $anterior !== $datos['archivo']) {
            Cotizacion::eliminarEvidenciaSinUso($anterior);
        }
    }

    public function evidencia(string $archivo)
    {
        $ruta = 'evidencias/cotizaciones/'.$archivo;
        abort_unless(Cotizacion::where('archivo', $ruta)->exists(), 404);
        $disco = Cotizacion::discoDeEvidencia($ruta);
        abort_unless($disco->exists($ruta), 404);

        return $disco->response($ruta, headers: ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "sandbox"]);
    }

    public function destroy(Cotizacion $cotizacion)
    {
        $alternativaId = $cotizacion->alternativa_id;
        $archivo = DB::transaction(function () use ($cotizacion) {
            $cotizacion = Cotizacion::lockForUpdate()->findOrFail($cotizacion->id);
            $cotizacion->delete();

            return $cotizacion->archivo;
        });

        if ($archivo) {
            Cotizacion::eliminarEvidenciaSinUso($archivo);
        }

        return redirect(NavegacionEconomica::volverAAlternativas($alternativaId))
            ->with('ok', 'Cotización eliminada correctamente.');
    }
}
