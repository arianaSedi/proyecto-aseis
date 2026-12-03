<?php

use App\Models\User;
use Illuminate\Contracts\Console\Kernel as ConsoleKernel;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

require dirname(__DIR__, 2).'/vendor/autoload.php';
$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(ConsoleKernel::class)->bootstrap();
$conexion = DB::connection();
if (! $app->environment('testing') || $conexion->getDriverName() !== 'pgsql' || $conexion->getDatabaseName() !== 'aseis_rbac_testing' || $conexion->scalar('SELECT current_database()') !== 'aseis_rbac_testing') {
    exit(2);
}
[, $usuario, $rol, $operacion] = $argv;
Auth::guard()->setUser(User::findOrFail($usuario));
$conexion->beforeExecuting(function (string $sql) {
    if (str_contains(strtolower($sql), 'for update')) {
        echo "esperando bloqueo\n";
        flush();
    }
});
$cabeceras = ['HTTP_ACCEPT' => 'application/json'];
$peticion = match ($operacion) {
    'retirar' => Request::create("/admin/usuarios/$usuario/roles/$rol", 'DELETE', server: $cabeceras),
    'desactivar' => Request::create("/admin/panel/usuarios/$usuario/estado", 'PATCH', [
        'activa' => 0, 'version_acceso' => 0, 'motivo' => 'Cambio de directiva',
    ], server: $cabeceras),
};
$kernel = $app->make(HttpKernel::class);
$respuesta = $kernel->handle($peticion);
$kernel->terminate($peticion, $respuesta);
echo $respuesta->getStatusCode()."\n";
