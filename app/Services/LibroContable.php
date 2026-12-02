<?php

namespace App\Services;

use App\Support\DineroContable;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use stdClass;

class LibroContable
{
    public const CLASES = [
        'activo' => 'Activo', 'pasivo' => 'Pasivo', 'patrimonio' => 'Patrimonio',
        'ingreso' => 'Ingreso', 'gasto' => 'Gasto y costo',
    ];

    public const TIPOS = [
        'apertura' => 'Apertura', 'movimiento' => 'Movimiento', 'ajuste' => 'Ajuste', 'reversion' => 'Reversión',
    ];

    public const MEDIOS = [
        'sin_desglose' => 'Fondos sin desglose', 'efectivo' => 'Efectivo',
        'banco' => 'Banco o transferencia', 'sin_movimiento' => 'Sin movimiento de fondos',
    ];

    public function __construct(private CierreContable $cierres) {}

    public function registrar(array $datos, int $usuario): int
    {
        $previo = fn () => DB::table('contable_asientos')->where('clave', $datos['clave'])
            ->where('usuario_id', $usuario)->value('id');
        if ($id = $previo()) {
            return $id;
        }
        $cuentas = DB::table('contable_cuentas')->whereIn('id', array_column($datos['partidas'], 'cuenta_id'))
            ->get()->keyBy('id');
        $partidas = [];
        $saldo = 0;
        $fondos = 0;
        foreach ($datos['partidas'] as $indice => $partida) {
            $cuenta = $cuentas->get($partida['cuenta_id']);
            $centavos = DineroContable::centavos($partida['importe']);
            if (! $cuenta || $centavos === 0) {
                throw ValidationException::withMessages(["partidas.$indice.importe" => 'Cada partida requiere una cuenta y un importe positivo.']);
            }
            if ($datos['tipo'] === 'apertura' && in_array($cuenta->clase, ['ingreso', 'gasto'], true)) {
                throw ValidationException::withMessages(["partidas.$indice.cuenta_id" => 'Una apertura solo admite cuentas de balance.']);
            }
            $importe = $partida['lado'] === 'D' ? $centavos : -$centavos;
            $saldo += $importe;
            $fondos += $cuenta->fondo ? $importe : 0;
            $partidas[] = ['cuenta_id' => $cuenta->id, 'lado' => $partida['lado'], 'centavos' => $centavos];
        }
        if ($saldo !== 0 || count(array_unique(array_column($partidas, 'cuenta_id'))) < 2) {
            throw ValidationException::withMessages(['partidas' => 'El debe y el haber deben ser iguales y usar al menos dos cuentas distintas.']);
        }

        try {
            return $this->guardarMovimiento($datos, $partidas, $fondos, $usuario);
        } catch (UniqueConstraintViolationException|ValidationException $error) {
            return $previo() ?? throw $error;
        }
    }

    private function guardarMovimiento(array $datos, array $partidas, int $fondos, int $usuario): int
    {
        return DB::transaction(function () use ($datos, $partidas, $fondos, $usuario) {
            $this->cierres->exigirFechaAbierta($datos['fecha']);
            $movimiento = null;
            if (isset($datos['caja_id'])) {
                $movimiento = DB::table('contable_caja')->lockForUpdate()->find($datos['caja_id']);
                if (! $movimiento || $movimiento->asiento_id !== null || $datos['tipo'] === 'apertura'
                    || $fondos !== (int) $movimiento->centavos
                    || (! $movimiento->fecha_aproximada && $movimiento->fecha !== $datos['fecha'])) {
                    throw ValidationException::withMessages([
                        'caja_id' => 'La referencia debe estar libre y coincidir con la fecha y el movimiento neto en fondos del asiento.',
                    ]);
                }
            }
            $asiento = $this->insertar([
                'clave' => $datos['clave'],
                'fecha' => $datos['fecha'],
                'tipo' => $datos['tipo'],
                'concepto' => $datos['concepto'],
                'referencia' => $datos['referencia'] ?? ($movimiento ? 'Caja general, AC '.$movimiento->referencia : null),
                'medio' => $datos['medio'] ?? null,
                'responsable' => $datos['responsable'] ?? null,
                'evento_id' => $datos['evento_id'] ?? null,
                'archivo' => $datos['archivo'] ?? null,
                'nombre_archivo' => $datos['nombre_archivo'] ?? null,
                'usuario_id' => $usuario,
            ], $partidas);
            if ($movimiento) {
                DB::table('contable_caja')->where('id', $movimiento->id)->update(['asiento_id' => $asiento]);
            }

            return $asiento;
        }, attempts: 3);
    }

    public function revertir(int $id, string $fecha, string $motivo, int $usuario): int
    {
        return DB::transaction(function () use ($id, $fecha, $motivo, $usuario) {
            $this->cierres->exigirFechaAbierta($fecha);
            $original = DB::table('contable_asientos')->lockForUpdate()->find($id);
            abort_unless($original, 404);
            if ($fecha < $original->fecha || $original->tipo === 'reversion'
                || DB::table('contable_asientos')->where('reversion_de', $id)->exists()) {
                throw ValidationException::withMessages(['fecha' => 'El asiento debe poder revertirse y la fecha no puede ser anterior al original.']);
            }
            $partidas = DB::table('contable_partidas')->where('asiento_id', $id)->orderBy('id')->get()
                ->map(fn (stdClass $partida) => [
                    'cuenta_id' => $partida->cuenta_id,
                    'lado' => $partida->lado === 'D' ? 'H' : 'D',
                    'centavos' => $partida->centavos,
                ])->all();
            $reversion = $this->insertar([
                'fecha' => $fecha,
                'tipo' => 'reversion',
                'concepto' => $motivo,
                'evento_id' => $original->evento_id,
                'usuario_id' => $usuario,
                'reversion_de' => $id,
            ], $partidas);
            DB::table('contable_caja')->where('asiento_id', $id)->update(['asiento_id' => null]);

            return $reversion;
        }, attempts: 3);
    }

    private function insertar(array $datos, array $partidas): int
    {
        $id = DB::table('contable_asientos')->insertGetId($datos + ['created_at' => now(), 'updated_at' => now()]);
        DB::table('contable_partidas')->insert(array_map(fn (array $partida) => $partida + ['asiento_id' => $id], $partidas));

        return $id;
    }
}
