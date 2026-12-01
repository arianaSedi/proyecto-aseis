<?php

namespace App\Support;

class DineroContable
{
    public const REGLA = 'regex:/\A[0-9]{1,9}(?:\.[0-9]{1,2})?\z/';

    public static function centavos(string $importe): int
    {
        [$entero, $decimales] = array_pad(explode('.', $importe, 2), 2, '');

        return ((int) $entero * 100) + (int) str_pad($decimales, 2, '0');
    }

    public static function formato(int $centavos): string
    {
        $magnitud = abs($centavos);

        return ($centavos < 0 ? '−' : '').'$'.number_format(intdiv($magnitud, 100)).'.'.str_pad((string) ($magnitud % 100), 2, '0', STR_PAD_LEFT);
    }
}
