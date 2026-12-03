<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Symfony\Component\Console\Question\Question;

class CrearUsuario extends Command
{
    protected $signature = 'aseis:crear-usuario';

    protected $description = 'Crea una cuenta de ASEIS sin roles';

    private const CORREO_EXISTENTE = 'Ya existe una cuenta con ese correo.';

    public function handle(): int
    {
        $nombre = trim((string) $this->ask('Nombre'));
        $correo = trim((string) $this->ask('Correo electrónico'));

        $identidad = Validator::make(['name' => $nombre, 'email' => $correo], [
            'name' => ['required', 'max:255'],
            'email' => ['bail', 'required', 'email', 'max:255', Rule::unique(User::class, 'email')],
        ], [
            'name.required' => 'Introduce un nombre.',
            'name.max' => 'El nombre admite hasta :max caracteres.',
            'email.required' => 'Introduce un correo electrónico.',
            'email.email' => 'Introduce un correo electrónico válido.',
            'email.max' => 'El correo admite hasta :max caracteres.',
            'email.unique' => self::CORREO_EXISTENTE,
        ]);
        if ($identidad->fails()) {
            $this->error($identidad->errors()->first());

            return self::FAILURE;
        }

        $clave = $this->leerClave('Contraseña');
        $validacion = Validator::make([
            'password' => $clave,
            'password_confirmation' => $this->leerClave('Confirmar contraseña'),
        ], [
            'password' => ['bail', 'required', 'confirmed', Password::defaults()],
        ], [
            'password.required' => 'Introduce una contraseña.',
            'password.confirmed' => 'Las contraseñas no coinciden.',
            'password.min' => 'La contraseña debe tener al menos :min caracteres.',
        ]);
        if ($validacion->fails()) {
            $this->error($validacion->errors()->first());

            return self::FAILURE;
        }

        // El índice único también protege dos altas simultáneas durante la confirmación.
        $usuario = User::query()->createOrFirst(['email' => $correo], ['name' => $nombre, 'password' => $clave]);
        if (! $usuario->wasRecentlyCreated) {
            $this->error(self::CORREO_EXISTENTE);

            return self::FAILURE;
        }

        $this->info("Cuenta creada sin roles para {$usuario->email}.");
        if ($usuario->sendEmailVerificationNotification()) {
            $this->info('Se envió el correo de confirmación.');
        } else {
            $this->warn('No se pudo enviar la confirmación. La persona puede solicitar otro enlace desde su perfil.');
        }

        return self::SUCCESS;
    }

    private function leerClave(string $etiqueta): string
    {
        $pregunta = (new Question($etiqueta))->setHidden(true)->setHiddenFallback(false)->setTrimmable(false);

        return rtrim((string) $this->output->askQuestion($pregunta), "\r\n");
    }
}
