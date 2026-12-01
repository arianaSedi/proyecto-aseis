<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use JsonException;
use RuntimeException;

class ImportarBloqueB extends Command
{
    protected $signature = 'aseis:importar-bloque-b';

    protected $description = 'Carga la transcripción privada del Bloque B en el registro de referencia';

    public function handle(): int
    {
        try {
            $contenido = Storage::disk('local')->get('bloque-b.json');
            if ($contenido === null) {
                throw new RuntimeException('Coloca la transcripción en storage/app/private/bloque-b.json.');
            }
            $datos = json_decode($contenido, true, flags: JSON_THROW_ON_ERROR);
            if (! is_array($datos)) {
                throw new RuntimeException('La base de referencia debe ser un objeto JSON.');
            }
            $validador = Validator::make($datos, [
                'corte' => ['required', 'date_format:Y-m-d'],
                'saldo_inicial' => ['required', 'integer', 'min:0'],
                'saldo_confirmado' => ['required', 'integer', 'min:0'],
                'entradas' => ['required', 'integer', 'min:0'],
                'salidas' => ['required', 'integer', 'min:0'],
                'movimientos' => ['required', 'array', 'list'],
                'movimientos.*' => ['required', 'array:referencia,fecha,fecha_aproximada,centavos,concepto'],
                'movimientos.*.referencia' => ['required', 'string', 'max:30', 'distinct'],
                'movimientos.*.fecha' => ['required', 'date_format:Y-m-d', 'before_or_equal:corte'],
                'movimientos.*.fecha_aproximada' => ['required', 'boolean'],
                'movimientos.*.centavos' => ['required', 'integer', 'not_in:0', 'between:-99999999999,99999999999'],
                'movimientos.*.concepto' => ['required', 'string', 'max:255'],
                'notas' => ['present', 'array'],
                'notas.*' => ['required', 'string'],
                'eventos' => ['present', 'array'],
                'eventos.*' => ['required', 'array:nombre,fuente,ingresos,costos,excedente,caja,nota'],
                'eventos.*.nombre' => ['required', 'string'],
                'eventos.*.fuente' => ['required', 'string'],
                'eventos.*.ingresos' => ['present', 'nullable', 'integer'],
                'eventos.*.costos' => ['present', 'nullable', 'integer'],
                'eventos.*.excedente' => ['present', 'nullable', 'integer'],
                'eventos.*.caja' => ['present', 'nullable', 'integer'],
                'eventos.*.nota' => ['present', 'nullable', 'string'],
                'inventario' => ['present', 'array'],
                'inventario.*' => ['required', 'array:bien,estado,valor,observacion'],
                'inventario.*.bien' => ['required', 'string'],
                'inventario.*.estado' => ['required', 'string'],
                'inventario.*.valor' => ['present', 'nullable', 'integer'],
                'inventario.*.observacion' => ['required', 'string'],
            ]);
            if ($validador->fails()) {
                throw new RuntimeException($validador->errors()->first());
            }
            $datos = $validador->validated();
            $montos = collect(array_column($datos['movimientos'], 'centavos'));
            if ($montos->sum(fn ($monto) => max(0, $monto)) !== (int) $datos['entradas']
                || $montos->sum(fn ($monto) => max(0, -$monto)) !== (int) $datos['salidas']
                || $datos['saldo_inicial'] + $montos->sum() !== (int) $datos['saldo_confirmado']) {
                throw new RuntimeException('Las entradas, salidas y saldo deben cuadrar con los movimientos transcritos.');
            }
            if (DB::table('contable_fuentes')->where('codigo', 'bloque-b')->exists()) {
                $this->info('El Bloque B ya está cargado.');

                return self::SUCCESS;
            }
            DB::transaction(function () use ($datos) {
                DB::table('contable_fuentes')->insert([
                    'codigo' => 'bloque-b', 'corte' => $datos['corte'],
                    'datos' => json_encode(Arr::except($datos, ['corte', 'movimientos']), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
                ]);
                DB::table('contable_caja')->insert(array_map(
                    fn (array $movimiento) => $movimiento + ['fuente' => 'bloque-b'],
                    $datos['movimientos'],
                ));
            }, attempts: 3);
        } catch (JsonException|RuntimeException $error) {
            $this->error($error->getMessage());

            return self::FAILURE;
        }
        $this->info(count($datos['movimientos']).' movimientos de caja incorporados como referencia.');

        return self::SUCCESS;
    }
}
