<?php

namespace App\Http\Controllers\Economia;

use App\Http\Controllers\Controller;
use App\Support\ReglasEconomicas;
use App\Models\Alternativa;
use App\Models\Cotizacion;
use App\Services\Historial;
use App\Support\NavegacionEconomica;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class AlternativaController extends Controller
{
    public function index(Request $request)
    {
        $filtro = ReglasEconomicas::validar($request, ['proveedor' => 'nullable|string|max:255']);
        $proveedor = $filtro['proveedor'] ?? '';
        $cotizaciones = fn ($q) => $q->where('proveedor', 'like', '%'.$proveedor.'%');
        $alternativas = Alternativa::query()
            ->when($proveedor !== '', fn ($q) => $q->withWhereHas('cotizaciones', $cotizaciones),
                fn ($q) => $q->with('cotizaciones'))
            ->orderBy('codigo')
            ->get();

        return view('alternativas.index', compact('alternativas', 'proveedor'));
    }

    public function create()
    {
        return view('alternativas.form', [
            'alternativa' => null
        ]);
    }

    public function store(Request $request)
    {
        $datos = $this->validar($request);

        ReglasEconomicas::conCodigoUnico(fn () => Alternativa::create($datos));

        return redirect(NavegacionEconomica::volverAAlternativas())
            ->with('ok', 'Alternativa registrada correctamente.');
    }

    public function show(Alternativa $alternativa)
    {
        $alternativa->load('cotizaciones');

        return view('alternativas.show', compact('alternativa'));
    }

    public function edit(Alternativa $alternativa)
    {
        return view('alternativas.form', compact('alternativa'));
    }

    public function update(Request $request, Alternativa $alternativa)
    {
        $datos = $this->validar($request, $alternativa);

        ReglasEconomicas::conCodigoUnico(fn () => DB::transaction(function () use ($alternativa, $datos) {
            $actual = Alternativa::lockForUpdate()->findOrFail($alternativa->id);
            $actual->fill($datos);
            Historial::importes($actual);
            $actual->save();
        }));

        return redirect(NavegacionEconomica::volverAAlternativas($alternativa->id))
            ->with('ok', 'Alternativa actualizada correctamente.');
    }

    public function destroy(Alternativa $alternativa)
    {
        $archivos = DB::transaction(function () use ($alternativa) {
            $alternativa = Alternativa::lockForUpdate()->findOrFail($alternativa->id);
            $archivos = $alternativa->cotizaciones()->lockForUpdate()->pluck('archivo')->filter();
            $alternativa->delete();

            return $archivos;
        });

        foreach ($archivos as $archivo) {
            Cotizacion::discoDeEvidencia($archivo)->delete($archivo);
        }

        return redirect(NavegacionEconomica::volverAAlternativas())
            ->with('ok', 'Alternativa eliminada correctamente.');
    }

    private function validar(Request $request, ?Alternativa $alternativa = null): array
    {
        if (is_string($request->input('codigo'))) {
            $request->merge(['codigo' => mb_strtoupper(trim($request->input('codigo')))]);
        }

        $codigoUnico = Rule::unique('alternativas', 'codigo');

        if ($alternativa) {
            $codigoUnico->ignore($alternativa->id);
        }

        return ReglasEconomicas::validar($request, [
            'codigo' => ['required', 'string', 'max:20', $codigoUnico],
            'nombre' => 'required|string|max:255',
            'descripcion' => ['nullable', ...ReglasEconomicas::texto()],
            'vida_util' => 'required|integer|min:1|max:100',
            'porcentaje_salvamento' => 'required|numeric|decimal:0,4|min:0|max:100',
            'costos_anuales' => 'required|'.ReglasEconomicas::IMPORTE,
            'ingresos_anuales' => 'required|'.ReglasEconomicas::IMPORTE,
        ]);
    }
}
