<?php

namespace Tests\Feature;

use App\Models\Permiso;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RbacSeeder;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MigracionEstadoCuentaTest extends TestCase
{
    public function test_actualiza_cuentas_existentes_y_conserva_el_catalogo_personalizado(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        $this->verificarBaseAislada();
        foreach (['0001_01_01_000000_create_users_table', '2026_11_28_000000_create_rbac_tables',
            '2026_11_30_000001_create_historial_table'] as $archivo) {
            (require database_path("migrations/$archivo.php"))->up();
        }
        $rol = Role::create(['codigo' => Role::ADMINISTRADOR, 'nombre' => 'Directiva']);
        $existente = DB::table('users')->insertGetId(['name' => 'Cuenta anterior', 'email' => 'antes@example.test', 'password' => 'hash']);
        DB::table('role_user')->insert(['user_id' => $existente, 'role_id' => $rol->id]);
        $previo = DB::table('historial')->insertGetId(['fecha' => now(), 'actor_id' => $existente, 'actor_nombre' => 'Cuenta anterior',
            'entidad' => 'roles', 'registro_id' => $rol->id, 'referencia' => 'Directiva', 'campo' => 'Permiso de prueba',
            'anterior' => 'Sin asignar', 'nuevo' => 'Asignado']);

        $migracion = require database_path('migrations/2026_12_02_000000_agregar_estado_de_cuentas.php');
        $migracion->up();
        $this->assertDatabaseHas('users', ['id' => $existente, 'activa' => 1, 'version_acceso' => 0]);
        $this->assertDatabaseHas('historial', ['id' => $previo, 'actor_id' => $existente, 'motivo' => null]);
        $this->assertTrue(User::findOrFail($existente)->can('usuarios.gestionar_estado'));
        $nuevo = DB::table('users')->insertGetId(['name' => 'Cuenta nueva', 'email' => 'nueva@example.test', 'password' => 'hash']);
        $this->assertDatabaseHas('users', ['id' => $nuevo, 'activa' => 1, 'version_acceso' => 0]);

        $rol->permisos()->detach(Permiso::where('codigo', 'usuarios.gestionar_estado')->sole());
        $migracion->up();
        $this->seed(RbacSeeder::class);
        $this->assertSame(0, $rol->permisos()->count());
    }
}
