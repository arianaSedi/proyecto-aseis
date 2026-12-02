<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;

class SesionController extends Controller
{
    public function store(Request $request): Response
    {
        $credenciales = $request->validate([
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Introduce tu correo electrónico.',
            'email.string' => 'Introduce un correo electrónico válido.',
            'email.email' => 'Introduce un correo electrónico válido.',
            'email.max' => 'El correo admite hasta :max caracteres.',
            'password.required' => 'Introduce tu contraseña.',
            'password.string' => 'Introduce una contraseña válida.',
        ]);

        $limite = 'login:'.hash('sha256', Str::lower($credenciales['email']).'|'.$request->ip());
        if (RateLimiter::tooManyAttempts($limite, 5)) {
            $segundos = RateLimiter::availableIn($limite);
            $mensaje = "Demasiados intentos. Vuelve a intentarlo en {$segundos} segundos.";
            $cabeceras = ['Retry-After' => $segundos];

            return $request->expectsJson()
                ? response()->json(['message' => $mensaje], 429, $cabeceras)
                : response()->view('auth.login', ['espera' => $mensaje, 'correo' => $credenciales['email']], 429, $cabeceras);
        }

        $desactivada = false;
        if (! Auth::attemptWhen($credenciales, function ($usuario) use (&$desactivada) {
            $desactivada = ! $usuario->activa;

            return ! $desactivada;
        })) {
            RateLimiter::hit($limite, 60);

            $mensaje = $desactivada
                ? 'Tu cuenta está desactivada. Contacta al administrador.'
                : 'El correo o la contraseña son incorrectos.';

            throw ValidationException::withMessages(['email' => $mensaje])
                ->redirectTo(route('login'))->status(401);
        }

        RateLimiter::clear($limite);
        $request->session()->regenerate();

        return $request->expectsJson() ? response()->noContent() : redirect()->intended(route('inicio'));
    }

    public function destroy(Request $request): Response
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return $request->expectsJson() ? response()->noContent() : redirect()->route('inicio');
    }
}
