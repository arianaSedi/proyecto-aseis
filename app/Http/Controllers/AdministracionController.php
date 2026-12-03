<?php

namespace App\Http\Controllers;

use App\Models\Permiso;
use App\Models\Role;
use App\Models\User;
use App\Services\Asignaciones;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class AdministracionController extends Controller
{
    public function __construct(private Asignaciones $asignaciones) {}

    public function usuarios(): JsonResponse
    {
        return response()->json(User::select('id', 'name', 'email', 'activa')
            ->with('roles:id,codigo,nombre')->orderBy('id')->paginate());
    }

    public function roles(): JsonResponse
    {
        return response()->json(Role::with('permisos:id,codigo,nombre')->orderBy('codigo')->get());
    }

    public function permisos(): JsonResponse
    {
        return response()->json(Permiso::orderBy('codigo')->get());
    }

    public function asignarRol(User $usuario, Role $rol): Response
    {
        $this->asignaciones->cambiarRol($usuario, $rol, true);

        return response()->noContent();
    }

    public function retirarRol(User $usuario, Role $rol): Response
    {
        $this->asignaciones->cambiarRol($usuario, $rol, false);

        return response()->noContent();
    }

    public function asignarPermiso(Role $rol, Permiso $permiso): Response
    {
        $this->asignaciones->cambiarPermiso($rol, $permiso, true);

        return response()->noContent();
    }

    public function retirarPermiso(Role $rol, Permiso $permiso): Response
    {
        $this->asignaciones->cambiarPermiso($rol, $permiso, false);

        return response()->noContent();
    }
}
