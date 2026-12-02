<?php

namespace App\Support;

use Closure;
use Illuminate\Validation\Rules\Password;

class ContrasenaNueva
{
    public static function reglas(): array
    {
        return [
            'bail', 'required', 'string', 'confirmed', Password::defaults(),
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
        ];
    }

    public const MENSAJES = [
        'password.required' => 'Introduce una contraseña nueva.',
        'password.string' => 'Introduce una contraseña válida.',
        'password.different' => 'Elige una contraseña distinta de la actual.',
        'password.confirmed' => 'La confirmación debe coincidir con la contraseña nueva.',
        'password.min' => 'Usa al menos :min caracteres.',
    ];
}
