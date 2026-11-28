<?php

namespace App\Http\Controllers\Economia;

use App\Http\Controllers\Controller;
use App\Models\Alternativa;
use App\Models\Cotizacion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class CotizacionController extends Controller
{
    public function store(Request $request, Alternativa $alternativa)
    {
        $this->guardar($request, $alternativa->cotizaciones()->make());

        return redirect()->route('alternativas.show', $alternativa)
            ->with('ok', 'Cotización registrada correctamente.');
    }

    public function update(Request $request, Cotizacion $cotizacion)
    {
        $this->guardar($request, $cotizacion);

        return redirect()->route('alternativas.show', $cotizacion->alternativa_id)
            ->with('ok', 'Cotización actualizada correctamente.');
    }

    private function guardar(Request $request, Cotizacion $cotizacion): void
    {
        if (is_string($request->input('codigo'))) {
            $request->merge(['codigo' => strtoupper(trim($request->input('codigo')))]);
        }

        $requerido = $request->isMethod('patch') ? ['sometimes', 'required'] : ['required'];
        $codigoUnico = Rule::unique('cotizaciones', 'codigo');
        if ($cotizacion->exists) {
            $codigoUnico->ignore($cotizacion);
        }
        $datos = $request->validate([
            'codigo' => [...$requerido, 'string', 'max:20', $codigoUnico],
            'proveedor' => [...$requerido, 'string', 'max:255'],
            'descripcion' => [...$requerido, 'string'],
            'monto' => [...$requerido, 'numeric', 'min:0.01'],
            'tipo_fuente' => [...$requerido, 'in:cotizacion,factura,captura,catalogo,entrevista,estimacion'],
            'fecha' => 'nullable|date',
            'condicion' => 'nullable|string',
            'archivo' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
        ]);

        unset($datos['archivo']);
        if ($request->hasFile('archivo')) {
            $datos['archivo'] = $request->file('archivo')->store('evidencias/cotizaciones', 'local');
            if ($datos['archivo'] === false) {
                throw new \RuntimeException('No se pudo guardar la evidencia.');
            }
        }

        try {
            $anterior = DB::transaction(function () use ($cotizacion, $datos) {
                if ($cotizacion->exists) {
                    $cotizacion = Cotizacion::lockForUpdate()->findOrFail($cotizacion->id);
                }
                $anterior = $cotizacion->archivo;
                $cotizacion->fill($datos)->save();

                return $anterior;
            });
        } catch (\Throwable $e) {
            if (isset($datos['archivo'])) {
                Storage::disk('local')->delete($datos['archivo']);
            }

            throw $e;
        }

        if ($anterior && isset($datos['archivo']) && $anterior !== $datos['archivo']) {
            Cotizacion::discoDeEvidencia($anterior)->delete($anterior);
        }
    }

    public function evidencia(string $archivo)
    {
        $ruta = 'evidencias/cotizaciones/'.$archivo;
        abort_unless(Cotizacion::where('archivo', $ruta)->exists(), 404);
        $disco = Cotizacion::discoDeEvidencia($ruta);
        abort_unless($disco->exists($ruta), 404);

        return $disco->response($ruta, headers: ['Cache-Control' => 'private, no-store']);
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
            Cotizacion::discoDeEvidencia($archivo)->delete($archivo);
        }

        return redirect()->route('alternativas.show', $alternativaId)
            ->with('ok', 'Cotización eliminada correctamente.');
    }
}
