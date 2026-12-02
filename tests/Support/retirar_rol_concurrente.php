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
[, $usuario, $rol] = $argv;
Auth::guard()->setUser(User::findOrFail($usuario));
$conexion->beforeExecuting(function (string $sql) {
    if (str_contains(strtolower($sql), 'for update')) {
        echo "esperando bloqueo\n";
        flush();
    }
});
$peticion = Request::create("/admin/usuarios/$usuario/roles/$rol", 'DELETE', server: ['HTTP_ACCEPT' => 'application/json']);
$kernel = $app->make(HttpKernel::class);
$respuesta = $kernel->handle($peticion);
$kernel->terminate($peticion, $respuesta);
echo $respuesta->getStatusCode()."\n";
