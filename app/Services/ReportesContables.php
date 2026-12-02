<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportesContables
{
    public function hoja(string $desde, string $hasta): Collection
    {
        $movimientos = DB::table('contable_partidas as p')
            ->join('contable_asientos as a', 'a.id', '=', 'p.asiento_id')
            ->leftJoin('contable_asientos as original', 'original.id', '=', 'a.reversion_de')
            ->where('a.fecha', '<=', $hasta)
            ->groupBy('p.cuenta_id')
            ->select('p.cuenta_id')
            ->selectRaw("SUM(CASE WHEN a.fecha < ? THEN CASE WHEN p.lado = 'D' THEN p.centavos ELSE -CAST(p.centavos AS {$this->entero()}) END ELSE 0 END) as inicial", [$desde]);

        foreach (['D' => 'debe', 'H' => 'haber'] as $lado => $columna) {
            $movimientos->selectRaw(
                "SUM(CASE WHEN a.fecha >= ? AND p.lado = ? AND COALESCE(original.tipo, a.tipo) <> 'ajuste' THEN p.centavos ELSE 0 END) as $columna",
                [$desde, $lado],
            )->selectRaw(
                "SUM(CASE WHEN a.fecha >= ? AND p.lado = ? AND COALESCE(original.tipo, a.tipo) = 'ajuste' THEN p.centavos ELSE 0 END) as ajuste_$columna",
                [$desde, $lado],
            );
        }

        return DB::table('contable_cuentas as c')
            ->joinSub($movimientos, 'm', 'm.cuenta_id', '=', 'c.id')
            ->select('c.*', 'm.inicial', 'm.debe', 'm.haber', 'm.ajuste_debe', 'm.ajuste_haber')
            ->orderBy('c.codigo')->get()
            ->map(function ($cuenta) {
                $cuenta->sin_ajustes = (int) $cuenta->inicial + (int) $cuenta->debe - (int) $cuenta->haber;
                $cuenta->ajustado = $cuenta->sin_ajustes + (int) $cuenta->ajuste_debe - (int) $cuenta->ajuste_haber;
                $cuenta->periodo = $cuenta->ajustado - (int) $cuenta->inicial;

                return $cuenta;
            });
    }

    public function estados(Collection $hoja): array
    {
        $ingresos = -$hoja->where('clase', 'ingreso')->sum('periodo');
        $gastos = $hoja->where('clase', 'gasto')->sum('periodo');
        $resultado = $ingresos - $gastos;
        $resultadoAnterior = -$hoja->where('clase', 'ingreso')->sum('inicial') - $hoja->where('clase', 'gasto')->sum('inicial');
        $activo = $hoja->where('clase', 'activo')->sum('ajustado');
        $pasivo = -$hoja->where('clase', 'pasivo')->sum('ajustado');
        $patrimonio = -$hoja->where('clase', 'patrimonio')->sum('ajustado') + $resultadoAnterior + $resultado;

        return compact('ingresos', 'gastos', 'resultado', 'resultadoAnterior', 'activo', 'pasivo', 'patrimonio');
    }

    public function partidas(int $cuenta, string $desde, string $hasta): Collection
    {
        return DB::table('contable_partidas as p')
            ->join('contable_asientos as a', 'a.id', '=', 'p.asiento_id')
            ->where('p.cuenta_id', $cuenta)->whereBetween('a.fecha', [$desde, $hasta])
            ->select('p.lado', 'p.centavos', 'a.id', 'a.fecha', 'a.concepto')
            ->orderBy('a.fecha')->orderBy('a.id')->orderBy('p.id')->get();
    }

    
    // MySQL usa SIGNED para convertir a entero con signo; PostgreSQL y SQLite usan BIGINT
    private function entero(): string
    {
        return DB::getDriverName() === 'mysql' ? 'SIGNED' : 'BIGINT';
    }
}
