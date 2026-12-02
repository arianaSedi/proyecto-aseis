<?php

namespace App\Http\Controllers;

use App\Models\User;
use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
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
            'password' => [
                'bail', 'required', 'string', 'different:current_password', 'confirmed', Password::defaults(),
                function (string $atributo, string $valor, Closure $error): void {
                    if (str_contains($valor, "\0")) {
                        $error('La contraseña contiene un carácter inválido.');
                    }
                    if (config('hashing.driver') === 'bcrypt') {
                        $limite = min(72, (int) (config('hashing.bcrypt.limit') ?: 72));
                        if (strlen($valor) > $limite) {
                            $error("Usa una contraseña de hasta {$limite} bytes.");
                        }
                    }
                },
            ],
        ], [
            'current_password.required' => 'Introduce tu contraseña actual.',
            'current_password.string' => 'Introduce una contraseña válida.',
            'current_password.current_password' => 'La contraseña actual es incorrecta.',
            'password.required' => 'Introduce una contraseña nueva.',
            'password.string' => 'Introduce una contraseña válida.',
            'password.different' => 'Elige una contraseña distinta de la actual.',
            'password.confirmed' => 'La confirmación debe coincidir con la contraseña nueva.',
            'password.min' => 'Usa al menos :min caracteres.',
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
