<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\EmailVerificationRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class VerificacionCorreoController extends Controller
{
    public function verificar(EmailVerificationRequest $request): RedirectResponse
    {
        $request->fulfill();

        return to_route('perfil.mostrar')->with('ok', 'Correo electrónico confirmado.');
    }

    public function reenviar(Request $request): RedirectResponse
    {
        $usuario = $request->user();
        if ($usuario->hasVerifiedEmail()) {
            return to_route('perfil.mostrar')->with('ok', 'Tu correo ya está confirmado.');
        }

        return $usuario->sendEmailVerificationNotification()
            ? to_route('perfil.mostrar')->with('ok', 'Enviamos un enlace para confirmar tu correo.')
            : to_route('perfil.mostrar')->withErrors(['verificacion' => 'No se pudo enviar el correo. Inténtalo más tarde.']);
    }
}
