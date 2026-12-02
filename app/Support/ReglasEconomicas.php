<?php

namespace App\Support;

use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ReglasEconomicas
{
    public const IMPORTE = 'numeric|decimal:0,2|min:0|max:999999999999.99';
    public const PRECIO = ['numeric', 'decimal:0,2', 'min:0.01', 'max:999999999999.99'];

    public static function conCodigoUnico(Closure $guardar): mixed
    {
        try {
            return $guardar();
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['codigo' => 'Ya existe un registro con ese código.']);
        }
    }

    public static function texto(): array
    {
        // Límite de 65 535 bytes, incluidos los caracteres multibyte.
        return ['bail', 'string', function ($campo, $valor, $fallar) {
            if (strlen($valor) > 65535) {
                $fallar('El texto supera los 65 535 bytes permitidos.');
            }
        }];
    }

    public static function validar(Request $request, array $reglas): array
    {
        return $request->validate($reglas, self::mensajes(), self::atributos());
    }

    // Mensajes en español compartidos por validate() y los Form Requests.
    public static function mensajes(): array
    {
        return [
            'required' => 'Completa el campo :attribute.',
            'required_if' => 'Completa :attribute para esta operación.',
            'string' => 'Introduce texto en :attribute.',
            'integer' => 'Introduce un número entero en :attribute.',
            'numeric' => 'Introduce un número en :attribute.',
            'decimal' => 'Usa el intervalo de decimales :decimal para :attribute.',
            'min' => 'El mínimo para :attribute es :min.',
            'max' => [
                'numeric' => 'El máximo para :attribute es :max.',
                'string' => 'El campo :attribute admite hasta :max caracteres.',
                'file' => 'La evidencia admite hasta 10 MB.',
                'array' => 'Introduce un valor válido para :attribute.',
            ],
            'unique' => 'Ya existe un registro con ese código.',
            'in' => 'Selecciona una opción válida para :attribute.',
            'after_or_equal' => 'La fecha debe ser igual o posterior a :date.',
            'date_format' => 'Introduce una fecha válida en formato año-mes-día.',
            'file' => 'Selecciona un archivo válido.',
            'uploaded' => 'No se pudo recibir la evidencia. Comprueba su tamaño.',
            'mimes' => 'Adjunta un PDF o una imagen JPG, PNG o WebP.',
            'extensions' => 'Usa una extensión PDF, JPG, JPEG, PNG o WebP.',
        ];
    }

    public static function atributos(): array
    {
        return [
            'codigo' => 'código', 'descripcion' => 'descripción', 'vida_util' => 'vida útil',
            'porcentaje_salvamento' => 'porcentaje de salvamento', 'costos_anuales' => 'costos anuales',
            'ingresos_anuales' => 'ingresos anuales', 'tipo_fuente' => 'tipo de fuente',
            'tmar' => 'TMAR', 'metodo' => 'método', 'cotizacion' => 'cotización',
            'frecuencia_origen' => 'frecuencia de origen', 'frecuencia_destino' => 'frecuencia de destino',
            'incremento_mantenimiento' => 'incremento del mantenimiento', 'perdida_valor' => 'pérdida de valor',
            'costo_mantenimiento' => 'costo de mantenimiento', 'operacion' => 'operación',
            'fuente_supuestos' => 'fuente de los supuestos',
        ];
    }
}