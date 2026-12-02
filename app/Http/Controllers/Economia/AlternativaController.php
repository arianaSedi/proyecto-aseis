<?php

namespace App\Http\Controllers\Economia;

use App\Http\Controllers\Controller;
use App\Http\Requests\AlternativaRequest;
use App\Models\Alternativa;
use App\Models\Cotizacion;
use App\Services\Historial;
use App\Support\NavegacionEconomica;
use App\Support\ReglasEconomicas;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AlternativaController extends Controller
{
    public function index(Request $request)
    {
        $filtro = ReglasEconomicas::validar($request, ['proveedor' => 'nullable|string|max:255']);
        $proveedor = $filtro['proveedor'] ?? '';
        $cotizaciones = fn ($q) => $q->whereLike('proveedor', '%'.$proveedor.'%');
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

    public function store(AlternativaRequest $request)
    {
        // Laravel valida con AlternativaRequest antes de entrar aquí.
        $datos = $request->validated();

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

    public function update(AlternativaRequest $request, Alternativa $alternativa)
    {
        $datos = $request->validated();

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
            Cotizacion::eliminarEvidenciaSinUso($archivo);
        }

        return redirect(NavegacionEconomica::volverAAlternativas())
            ->with('ok', 'Alternativa eliminada correctamente.');
    }
}