<?php

namespace Tests\Feature;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class CrearUsuarioTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->prepararBaseAislada();
    }

    public function test_crea_cuenta_con_hash_sin_roles_y_admite_la_asignacion_explicita(): void
    {
        $rol = Role::create(['codigo' => Role::ADMINISTRADOR, 'nombre' => 'Administrador']);
        $correo = 'ana@example.test';
        $clave = '  Clave de prueba  ';

        $this->artisan('aseis:crear-usuario')
            ->expectsQuestion('Nombre', ' Ana López ')
            ->expectsQuestion('Correo electrónico', " $correo ")
            ->expectsQuestion('Contraseña', $clave)
            ->expectsQuestion('Confirmar contraseña', $clave)
            ->assertSuccessful();

        $usuario = User::sole();
        $this->assertSame('Ana López', $usuario->name);
        $this->assertSame($correo, $usuario->email);
        $this->assertNotSame($clave, $usuario->password);
        $this->assertTrue(Hash::check($clave, $usuario->password));
        $this->assertDatabaseCount('role_user', 0);

        $this->artisan('aseis:otorgar-admin', ['email' => $correo])->assertSuccessful();
        $this->assertTrue($usuario->roles()->whereKey($rol->id)->exists());
    }

    public function test_correo_duplicado_conserva_cuenta_hash_y_roles(): void
    {
        $existente = User::factory()->create();
        $rol = Role::create(['codigo' => 'registro', 'nombre' => 'Registro']);
        $existente->asignarRol($rol);
        $original = $existente->fresh()->getRawOriginal();

        $this->artisan('aseis:crear-usuario')
            ->expectsQuestion('Nombre', 'Otro nombre')
            ->expectsQuestion('Correo electrónico', DB::getDriverName() === 'pgsql' ? strtoupper($existente->email) : $existente->email)
            ->expectsOutput('Ya existe una cuenta con ese correo.')
            ->assertFailed();

        $this->assertSame($original, User::sole()->getRawOriginal());
        $this->assertTrue($existente->roles()->whereKey($rol->id)->exists());
    }

    #[DataProvider('identidadesInvalidas')]
    public function test_rechaza_datos_de_identidad_invalidos(string $nombre, string $correo): void
    {
        $this->artisan('aseis:crear-usuario')
            ->expectsQuestion('Nombre', $nombre)
            ->expectsQuestion('Correo electrónico', $correo)
            ->assertFailed();
        $this->assertDatabaseCount('users', 0);
    }

    public static function identidadesInvalidas(): array
    {
        return [
            'nombre vacío' => ['   ', 'ana@example.test'],
            'correo inválido' => ['Ana', 'sin-arroba'],
        ];
    }

    #[DataProvider('clavesInvalidas')]
    public function test_rechaza_contrasena_invalida_o_distinta_de_la_confirmacion(string $clave, string $confirmacion): void
    {
        $this->artisan('aseis:crear-usuario')
            ->expectsQuestion('Nombre', 'Ana')
            ->expectsQuestion('Correo electrónico', 'ana@example.test')
            ->expectsQuestion('Contraseña', $clave)
            ->expectsQuestion('Confirmar contraseña', $confirmacion)
            ->assertFailed();
        $this->assertDatabaseCount('users', 0);
    }

    public static function clavesInvalidas(): array
    {
        return [
            'confirmación distinta' => ['Clave de prueba', 'Otra contraseña'],
            'clave vacía' => ['', ''],
            'clave corta' => ['abc', 'abc'],
        ];
    }
}
