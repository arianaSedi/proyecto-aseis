<?php

use App\Models\Role;
use App\Models\User;
use App\Services\Asignaciones;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('aseis:otorgar-admin {email : Correo de una cuenta existente}', function (string $email) {
    $usuario = User::where('email', $email)->first();
    if (! $usuario) {
        $this->error('No existe una cuenta con ese correo.');

        return 1;
    }

    $rol = Role::where('codigo', Role::ADMINISTRADOR)->first();
    if (! $rol) {
        $this->error('Primero ejecuta php artisan db:seed --class=RbacSeeder.');

        return 1;
    }

    Asignaciones::transaccion(fn () => $usuario->asignarRol($rol));
    $this->info("Rol administrador asignado a {$usuario->email}.");

    return 0;
})->purpose('Otorga explícitamente el rol administrador a una cuenta de ASEIS');
