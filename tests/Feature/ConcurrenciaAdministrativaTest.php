<?php

namespace Tests\Feature;

use App\Models\Permiso;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ConcurrenciaAdministrativaTest extends TestCase
{
    public static function operaciones(): array
    {
        return [
            'dos retiradas de rol' => [['retirar', 'retirar']],
            'dos desactivaciones' => [['desactivar', 'desactivar']],
            'desactivación y retirada de rol' => [['desactivar', 'retirar']],
        ];
    }

    #[DataProvider('operaciones')]
    public function test_dos_peticiones_superpuestas_conservan_un_administrador_activo(array $operaciones): void
    {
        $db = DB::connection();
        if ($db->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Esta prueba necesita dos conexiones concurrentes a PostgreSQL.');
        }
        $this->verificarBaseAislada();
        $this->artisan('migrate')->assertSuccessful();
        $this->assertSame(0, User::count(), 'Se requiere una base de pruebas sin cuentas previas.');
        $rol = Role::create(['codigo' => 'prueba_concurrencia', 'nombre' => 'Administrador de prueba']);
        $permisosNuevos = [];
        $usuarios = [];
        $procesos = [];
        try {
            foreach ([...Permiso::ADMINISTRACION_OPERATIVA, 'usuarios.gestionar_estado'] as $codigo) {
                $permiso = Permiso::firstOrCreate(['codigo' => $codigo], ['nombre' => Permiso::CATALOGO[$codigo]]);
                if ($permiso->wasRecentlyCreated) {
                    $permisosNuevos[] = $permiso->id;
                }
                $rol->asignarPermiso($permiso);
            }
            foreach (User::factory()->count(2)->create() as $usuario) {
                $usuarios[] = $usuario->id;
                $usuario->asignarRol($rol);
            }

            // Los dos kernels HTTP deben llegar al mismo bloqueo antes de soltarlo.
            $db->beginTransaction();
            Permiso::where('codigo', 'usuarios.crear')->lockForUpdate()->sole();

            foreach ($usuarios as $i => $id) {
                $proceso = new Process([PHP_BINARY, base_path('tests/Support/operacion_administrativa_concurrente.php'),
                    (string) $id, (string) $rol->id, $operaciones[$i]], base_path(), [
                    'APP_ENV' => 'testing', 'DB_CONNECTION' => 'pgsql', 'DB_DATABASE' => $db->getDatabaseName(),
                    'DB_HOST' => $db->getConfig('host'), 'DB_PORT' => (string) $db->getConfig('port'),
                    'DB_USERNAME' => $db->getConfig('username'), 'DB_PASSWORD' => $db->getConfig('password'),
                    'DB_URL' => '', 'SESSION_DRIVER' => 'array', 'CACHE_STORE' => 'array',
                ]);
                $proceso->start();
                $procesos[] = $proceso;
            }
            $fin = microtime(true) + 40;
            foreach ($procesos as $proceso) {
                while (! str_contains($proceso->getOutput(), 'esperando bloqueo') && $proceso->isRunning() && microtime(true) < $fin) {
                    usleep(20000);
                }
                $this->assertStringContainsString('esperando bloqueo', $proceso->getOutput(), $proceso->getErrorOutput());
            }
            $db->commit();
            $estados = [];
            foreach ($procesos as $proceso) {
                $this->assertSame(0, $proceso->wait(), $proceso->getErrorOutput());
                $lineas = explode("\n", trim($proceso->getOutput()));
                $estados[] = (int) end($lineas);
            }
            $this->assertEqualsCanonicalizing([204, 422], $estados);
            $this->assertSame(1, $rol->usuarios()->where('activa', true)->count());
            $this->assertSame(1, DB::table('historial')->whereIn('actor_id', $usuarios)->count());
        } finally {
            if ($db->transactionLevel() > 0) {
                $db->rollBack();
            }
            foreach ($procesos as $proceso) {
                $proceso->stop();
            }
            DB::table('historial')->whereIn('actor_id', $usuarios)->where('entidad', 'users')
                ->whereIn('registro_id', $usuarios)->delete();
            User::destroy($usuarios);
            $rol->delete();
            Permiso::destroy($permisosNuevos);
        }
    }
}
