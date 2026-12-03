<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ContrasenaNueva;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class PerfilController extends Controller
{
    public function mostrar(Request $request): Response
    {
        $cuenta = $request->user();

        return response()->view('perfil', [
            'cuenta' => $cuenta,
            'rolesUsuario' => $cuenta->roles()->orderBy('nombre')->pluck('nombre'),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function cambiarContrasena(Request $request): RedirectResponse
    {
        $datos = $request->validate([
            'current_password' => ['bail', 'required', 'string', 'current_password:web'],
            'password' => [...ContrasenaNueva::reglas(), 'different:current_password'],
        ], ContrasenaNueva::MENSAJES + [
            'current_password.required' => 'Introduce tu contraseña actual.',
            'current_password.string' => 'Introduce una contraseña válida.',
            'current_password.current_password' => 'La contraseña actual es incorrecta.',
        ]);

        $cuenta = $request->user();
        $actualizadas = User::query()->whereKey($cuenta->getKey())
            ->where('password', $cuenta->getAuthPassword())
            ->update(['password' => Hash::make($datos['password'])]);
        if ($actualizadas !== 1) {
            throw ValidationException::withMessages([
                'current_password' => 'La contraseña cambió durante esta solicitud. Vuelve a intentarlo.',
            ]);
        }

        $request->session()->regenerate(true);

        return to_route('perfil.mostrar')->with('ok', 'Contraseña actualizada.');
    }
}
