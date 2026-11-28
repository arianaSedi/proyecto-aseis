<?php

namespace App\Http\Controllers;

use App\Models\Permiso;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class AdministracionController extends Controller
{
    public function usuarios(): JsonResponse
    {
        return response()->json(User::select('id', 'name', 'email')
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
        $usuario->asignarRol($rol);

        return response()->noContent();
    }

    public function retirarRol(User $usuario, Role $rol): Response
    {
        $usuario->roles()->detach($rol->id);

        return response()->noContent();
    }

    public function asignarPermiso(Role $rol, Permiso $permiso): Response
    {
        $rol->asignarPermiso($permiso);

        return response()->noContent();
    }

    public function retirarPermiso(Role $rol, Permiso $permiso): Response
    {
        $rol->permisos()->detach($permiso->id);

        return response()->noContent();
    }
}
