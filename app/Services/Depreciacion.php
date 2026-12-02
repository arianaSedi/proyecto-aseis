<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Cálculo de la depreciación por dos métodos:
 *  - Línea recta:            D = (P - S) / n
 *  - Suma de dígitos (SDA):  D_t = (n - t + 1) / SDA × (P - S),  SDA = n(n + 1) / 2
 */
class Depreciacion
{
    public const METODOS = [
        'linea_recta' => 'Línea recta',
        'suma_digitos' => 'Suma de los dígitos de los años',
    ];

    // Depreciación de un año concreto.
    public static function anual(string $metodo, float $base, int $n, int $anio): float
    {
        if ($n <= 0) {
            throw new InvalidArgumentException('La vida útil debe ser positiva.');
        }

        return match ($metodo) {
            'linea_recta' => $base / $n,
            'suma_digitos' => (($n - $anio + 1) / ($n * ($n + 1) / 2)) * $base,
            default => throw new InvalidArgumentException("Método de depreciación desconocido: $metodo"),
        };
    }

    // Tabla año por año: depreciación, acumulada y valor en libros.
    public static function tabla(string $metodo, float $costo, float $salvamento, int $n): array
    {
        $base = $costo - $salvamento;
        $sda = $n * ($n + 1) / 2;
        $acumulada = 0.0;
        $filas = [];

        for ($t = 1; $t <= $n; $t++) {
            $depreciacion = self::anual($metodo, $base, $n, $t);
            $acumulada += $depreciacion;

            $filas[] = [
                'anio' => $t,
                'fraccion' => $metodo === 'suma_digitos' ? ($n - $t + 1).'/'.$sda : null,
                'depreciacion' => $depreciacion,
                'acumulada' => $acumulada,
                'valor_libros' => $costo - $acumulada,
            ];
        }

        return $filas;
    }

    // Las dos tablas juntas, para compararlas.
    public static function tablas(float $costo, float $salvamento, int $n): array
    {
        $tablas = [];
        foreach (array_keys(self::METODOS) as $metodo) {
            $tablas[$metodo] = self::tabla($metodo, $costo, $salvamento, $n);
        }

        return $tablas;
    }
}