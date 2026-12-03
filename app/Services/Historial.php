<?php

namespace App\Services;

use App\Models\Alternativa;
use App\Models\Cotizacion;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class Historial
{
    public static function importes(Alternativa|Cotizacion $registro): void
    {
        $campos = $registro instanceof Cotizacion ? ['monto'] : ['costos_anuales', 'ingresos_anuales'];
        foreach ($campos as $campo) {
            if ($registro->isDirty($campo)) {
                self::anotar($registro->getTable(), $registro->id, $registro->codigo, $campo,
                    $registro->getOriginal($campo), $registro->$campo);
            }
        }
    }

    public static function acceso(User|Role $registro, string $campo, bool $asignar): void
    {
        self::anotar($registro->getTable(), $registro->id, $registro instanceof User ? $registro->name : $registro->codigo,
            $campo, $asignar ? 'Sin asignar' : 'Asignado', $asignar ? 'Asignado' : 'Sin asignar');
    }

    public static function estadoCuenta(User $cuenta, bool $anterior, string $motivo): void
    {
        self::anotar($cuenta->getTable(), $cuenta->id, $cuenta->name, 'Estado de la cuenta',
            $anterior ? 'Activa' : 'Inactiva', $cuenta->activa ? 'Activa' : 'Inactiva', $motivo);
    }

    private static function anotar(string $entidad, int $id, string $referencia, string $campo, string $anterior, string $nuevo, ?string $motivo = null): void
    {
        $actor = Auth::user();
        DB::table('historial')->insert([
            'fecha' => now(), 'actor_id' => $actor->id, 'actor_nombre' => $actor->name,
            'entidad' => $entidad, 'registro_id' => $id, 'referencia' => $referencia,
            'campo' => $campo, 'anterior' => $anterior, 'nuevo' => $nuevo, 'motivo' => $motivo,
        ]);
    }
}
