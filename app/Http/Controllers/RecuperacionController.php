<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\ContrasenaNueva;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ViewErrorBag;
use Illuminate\Validation\ValidationException;

class RecuperacionController extends Controller
{
    private const CORREO = ['bail', 'required', 'string', 'email', 'max:255'];

    public function solicitar(Request $request): RedirectResponse
    {
        $datos = $request->validate(['email' => self::CORREO], ['email.*' => 'Introduce un correo electrónico válido.']);
        DB::transaction(fn () => Password::sendResetLink($datos + $this->cuentaActivaBloqueada()));

        return to_route('password.request')->with('estado', 'Si hay una cuenta habilitada asociada a ese correo, recibirás un enlace para restablecer tu contraseña');
    }

    public function abrir(Request $request): Response|RedirectResponse
    {
        $enlace = $this->leerEnlace($request);
        $usuario = $enlace ? User::where('email', $enlace['email'])->where('activa', true)->first() : null;
        if (! $usuario || ! Password::tokenExists($usuario, $enlace['token'])) {
            return $this->enlaceInvalido();
        }

        return response()->view('auth.nueva', $enlace)->header('Cache-Control', 'private, no-store');
    }

    public function restablecer(Request $request): Response|RedirectResponse
    {
        $enlace = $this->leerEnlace($request);
        if (! $enlace) {
            return $this->enlaceInvalido();
        }

        $credenciales = $enlace + $this->cuentaActivaBloqueada() + ['password' => $request->input('password')];
        try {
            $estado = DB::transaction(fn () => Password::reset($credenciales, function (User $cuenta) use ($request) {
                $datos = Validator::make($request->only('password', 'password_confirmation'),
                    ['password' => ContrasenaNueva::reglas()], ContrasenaNueva::MENSAJES)->validate();
                if (Hash::check($datos['password'], $cuenta->password)) {
                    throw ValidationException::withMessages(['password' => ContrasenaNueva::MENSAJES['password.different']]);
                }
                $cuenta->password = Hash::make($datos['password']);
                $cuenta->version_acceso++;
                $cuenta->setRememberToken(null);
                $cuenta->save();
                event(new PasswordReset($cuenta));
            }));
        } catch (ValidationException $error) {
            // La persona puede corregir el formulario sin guardar el token en la sesión.
            $errores = (new ViewErrorBag)->put('default', $error->validator->errors());

            return response()->view('auth.nueva', $enlace + ['errors' => $errores], 422)
                ->header('Cache-Control', 'private, no-store');
        }

        if ($estado !== Password::PASSWORD_RESET) {
            return $this->enlaceInvalido();
        }

        return to_route('login')->with('estado', 'Contraseña restablecida. Inicia sesión con tu nueva contraseña.');
    }

    private function leerEnlace(Request $request): ?array
    {
        $validador = Validator::make($request->only('email', 'token'), [
            'email' => self::CORREO, 'token' => ['required', 'string', 'size:64', 'alpha_num:ascii'],
        ]);

        return $validador->passes() ? $validador->validated() : null;
    }

    private function cuentaActivaBloqueada(): array
    {
        // El proveedor Eloquent aplica este bloqueo antes de consultar o consumir el token.
        // Así se serializan dos usos del enlace y los cambios de estado de esta cuenta.
        return ['activa' => true, fn ($query) => $query->lockForUpdate()];
    }

    private function enlaceInvalido(): RedirectResponse
    {
        return to_route('password.request')->with('estado', 'El enlace ya no es válido. Puedes solicitar otro.');
    }
}
