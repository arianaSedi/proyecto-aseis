<?php

namespace App\Http\Controllers;

use App\Models\Role;
use App\Services\Asignaciones;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ImpactoRolController extends Controller
{
    public function preparar(Request $request, Role $rol, Asignaciones $asignaciones)
    {
        $datos = $request->validate([
            'agregar' => ['sometimes', 'array'], 'retirar' => ['sometimes', 'array'],
            'agregar.*' => ['integer', 'distinct', 'exists:permisos,id'],
            'retirar.*' => ['integer', 'distinct', 'exists:permisos,id'],
        ], ['array' => 'Selecciona permisos de la lista.', 'integer' => 'Selecciona un permiso válido.',
            'distinct' => 'Cada permiso debe aparecer una sola vez.', 'exists' => 'El permiso seleccionado ya no existe.']);
        $agregar = $datos['agregar'] ?? [];
        $retirar = $datos['retirar'] ?? [];
        if ((! $agregar && ! $retirar) || array_intersect($agregar, $retirar)) {
            throw ValidationException::withMessages(['asignacion' => 'Selecciona al menos un cambio y una sola acción por permiso.']);
        }
        $impacto = Asignaciones::transaccion(fn () => $asignaciones->impacto($rol, $agregar, $retirar));
        $request->session()->put('previa.'.$rol->id, [
            'actor' => $request->user()->id, 'token' => Str::random(40),
            'agregar' => array_column($impacto['agregar'], 'id'), 'retirar' => array_column($impacto['retirar'], 'id'),
            'impacto' => $impacto,
        ]);

        return redirect()->route('panel.impacto', $rol);
    }

    private function previa(Request $request, Role $rol): array
    {
        $previa = $request->session()->get('previa.'.$rol->id);
        abort_unless($previa && $previa['actor'] === $request->user()->id, 404);

        return $previa;
    }

    public function mostrar(Request $request, Role $rol)
    {
        $previa = $this->previa($request, $rol);

        $puedeConfirmar = (! $previa['agregar'] || $request->user()->can('roles.asignar_permisos'))
            && (! $previa['retirar'] || $request->user()->can('roles.retirar_permisos'));

        return view('admin.impacto', [
            'rol' => $rol, 'impacto' => $previa['impacto'], 'token' => $previa['token'], 'puedeConfirmar' => $puedeConfirmar,
        ]);
    }

    public function confirmar(Request $request, Role $rol, Asignaciones $asignaciones)
    {
        $previa = $this->previa($request, $rol);
        if (! is_string($request->input('token')) || ! hash_equals($previa['token'], $request->input('token'))) {
            return redirect()->route('panel.impacto', $rol)->withErrors(['asignacion' => 'Revisa la vista previa vigente antes de confirmar.']);
        }
        $actual = $asignaciones->confirmar($rol, $previa);
        if ($actual !== null) {
            $previa['impacto'] = $actual;
            $previa['token'] = Str::random(40);
            $request->session()->put('previa.'.$rol->id, $previa);

            return redirect()->route('panel.impacto', $rol)->withErrors(['asignacion' => 'Las asignaciones cambiaron. Revisa el impacto actualizado y confirma de nuevo.']);
        }
        $request->session()->forget('previa.'.$rol->id);

        return redirect()->route('panel.rol', $rol)->with('ok', 'Permisos del rol actualizados.');
    }

    public function cancelar(Request $request, Role $rol)
    {
        $request->session()->forget('previa.'.$rol->id);

        return redirect()->route('panel.rol', $rol)->with('ok', 'Edición cancelada.');
    }
}
