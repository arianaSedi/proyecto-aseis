<?php

namespace Database\Seeders;

use App\Models\User;
use App\Services\LibroContable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoContableSeeder extends Seeder
{
    // Datos contables FICTICIOS para revisar el sistema sin exponer la información de ASEIS.
    public function run(): void
    {
        $usuario = User::where('email', env('ASEIS_ADMIN_EMAIL', 'javier.paiz@aseis.test'))->value('id')
            ?? User::query()->value('id');

        if (! $usuario) {
            $this->command?->warn('No hay usuarios; se omiten los datos contables de demostración.');

            return;
        }

        $cuenta = fn (string $codigo) => DB::table('contable_cuentas')->where('codigo', $codigo)->value('id');

        $evento = function (string $nombre, string $fecha, string $descripcion) use ($usuario) {
            DB::table('contable_eventos')->updateOrInsert(
                ['fecha' => $fecha, 'nombre' => $nombre],
                ['descripcion' => $descripcion, 'usuario_id' => $usuario, 'created_at' => now(), 'updated_at' => now()]
            );

            return DB::table('contable_eventos')->where('fecha', $fecha)->where('nombre', $nombre)->value('id');
        };

        $camisas = $evento('[Demo] Venta de camisas', '2026-03-15', 'Evento ficticio para demostración.');
        $rifa = $evento('[Demo] Rifa de fin de ciclo', '2026-06-20', 'Evento ficticio para demostración.');

        // [clave fija, fecha, tipo, concepto, medio, evento, [[cuenta, lado, importe], ...]]
        $asientos = [
            ['00000000-0000-4000-8000-000000000001', '2026-01-05', 'apertura', '[Demo] Apertura de fondos', 'efectivo', null,
                [['1102', 'D', '1500.00'], ['3101', 'H', '1500.00']]],
            ['00000000-0000-4000-8000-000000000002', '2026-03-10', 'movimiento', '[Demo] Compra de camisas para la venta', 'efectivo', $camisas,
                [['5101', 'D', '420.00'], ['1102', 'H', '420.00']]],
            ['00000000-0000-4000-8000-000000000003', '2026-03-15', 'movimiento', '[Demo] Venta de 70 camisas a $10', 'efectivo', $camisas,
                [['1102', 'D', '700.00'], ['4101', 'H', '700.00']]],
            ['00000000-0000-4000-8000-000000000004', '2026-06-01', 'movimiento', '[Demo] Compra de premios para la rifa', 'efectivo', $rifa,
                [['5102', 'D', '150.00'], ['1102', 'H', '150.00']]],
            ['00000000-0000-4000-8000-000000000005', '2026-06-20', 'movimiento', '[Demo] Venta de números de la rifa', 'efectivo', $rifa,
                [['1102', 'D', '640.00'], ['4102', 'H', '640.00']]],
            ['00000000-0000-4000-8000-000000000006', '2026-07-08', 'movimiento', '[Demo] Compra de prensa térmica', 'efectivo', null,
                [['1201', 'D', '395.00'], ['1102', 'H', '395.00']]],
            ['00000000-0000-4000-8000-000000000007', '2026-09-12', 'movimiento', '[Demo] Mantenimiento de equipo', 'efectivo', null,
                [['5201', 'D', '25.00'], ['1102', 'H', '25.00']]],
            ['00000000-0000-4000-8000-000000000008', '2026-11-30', 'ajuste', '[Demo] Depreciación del periodo (línea recta)', 'sin_movimiento', null,
                [['5291', 'D', '29.63'], ['1291', 'H', '29.63']]],
        ];

        $libro = app(LibroContable::class);

        foreach ($asientos as [$clave, $fecha, $tipo, $concepto, $medio, $eventoId, $partidas]) {
            $libro->registrar([
                'clave' => $clave,
                'fecha' => $fecha,
                'tipo' => $tipo,
                'concepto' => $concepto,
                'medio' => $medio,
                'responsable' => 'Tesorería (demo)',
                'evento_id' => $eventoId,
                'partidas' => array_map(fn ($p) => [
                    'cuenta_id' => $cuenta($p[0]),
                    'lado' => $p[1],
                    'importe' => $p[2],
                ], $partidas),
            ], $usuario);
        }

        $this->command?->info('Datos contables de demostración cargados (8 asientos, 2 eventos).');
    }
}