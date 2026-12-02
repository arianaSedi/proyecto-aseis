<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CierreContable
{
    public function cerradoHasta(): ?string
    {
        return $this->control()->soleValue('cerrado_hasta');
    }

    public function primeraFechaAbierta(): ?string
    {
        $corte = $this->cerradoHasta();

        return $corte === null ? null : CarbonImmutable::parse($corte)->addDay()->toDateString();
    }

    public function exigirFechaAbierta(string $fecha): void
    {
        // El asiento y el cierre deben tomar el bloqueo antes de modificar el diario.
        $corte = $this->control()->sharedLock()->soleValue('cerrado_hasta');
        if ($corte !== null && $fecha <= $corte) {
            throw ValidationException::withMessages([
                'fecha' => "El diario está cerrado hasta el {$corte}. Usa una fecha posterior.",
            ]);
        }
    }

    public function cerrar(string $mes, int $usuario, ?string $nota): void
    {
        $corte = CarbonImmutable::createFromFormat('!Y-m', $mes)->endOfMonth()->toDateString();
        if ($corte >= now()->startOfMonth()->toDateString()) {
            throw ValidationException::withMessages(['mes' => 'Solo puedes cerrar un mes que ya terminó.']);
        }

        DB::transaction(function () use ($corte, $usuario, $nota) {
            $anterior = $this->control()->lockForUpdate()->soleValue('cerrado_hasta');
            if ($anterior !== null && $corte <= $anterior) {
                throw ValidationException::withMessages(['mes' => "El diario ya está cerrado hasta el {$anterior}."]);
            }
            DB::table('contable_cierres')->insert([
                'fecha_corte' => $corte,
                'cerrado_por' => $usuario,
                'cerrado_en' => now(),
                'nota' => $nota,
            ]);
            $this->control()->update(['cerrado_hasta' => $corte]);
        }, attempts: 3);
    }

    public function reabrir(int $cierre, int $usuario, string $motivo): void
    {
        DB::transaction(function () use ($cierre, $usuario, $motivo) {
            $corte = $this->control()->lockForUpdate()->soleValue('cerrado_hasta');
            $afectados = DB::table('contable_cierres')->where('id', $cierre)
                ->where('fecha_corte', $corte)->whereNull('reabierto_en')
                ->update([
                    'reabierto_en' => now(),
                    'reabierto_por' => $usuario,
                    'motivo_reapertura' => $motivo,
                ]);
            if ($afectados !== 1) {
                throw ValidationException::withMessages(['motivo' => 'Solo se puede reabrir el cierre vigente.']);
            }

            $anterior = DB::table('contable_cierres')->whereNull('reabierto_en')
                ->orderByDesc('fecha_corte')->lockForUpdate()->value('fecha_corte');
            $this->control()->update(['cerrado_hasta' => $anterior]);
        }, attempts: 3);
    }

    private function control(): Builder
    {
        return DB::table('contable_control')->where('id', 1);
    }
}
