<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminDocenteSeeder extends Seeder
{
    public function run(): void
    {
        $correo = env('ASEIS_ADMIN_EMAIL', 'javier.paiz@aseis.test');
        $claveEnv = env('ASEIS_ADMIN_PASSWORD');
        $clave = null;

        $usuario = User::where('email', $correo)->first();

        if (! $usuario) {
            $clave = $claveEnv ?: Str::password(14);
            $usuario = User::create([
                'name' => 'Javier Paiz',
                'email' => $correo,
                'password' => $clave,
            ]);
        }

        // La cuenta queda verificada para que pueda entrar sin confirmar el correo.
        if (! $usuario->email_verified_at) {
            $usuario->forceFill(['email_verified_at' => now()])->save();
        }

        $rol = Role::where('codigo', Role::ADMINISTRADOR)->firstOrFail();
        $usuario->asignarRol($rol);

        $this->command?->info("Administrador listo: {$correo}");
        if ($clave && ! $claveEnv) {
            $this->command?->warn("Contraseña generada: {$clave}  (guárdala y cámbiala desde Perfil)");
        }
    }
}