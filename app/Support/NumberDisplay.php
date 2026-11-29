<?php

namespace App\Support;

class NumberDisplay
{
    public static function format(
        int|float|string|null $number,
        int $decimals = 0,
        string $decimalSeparator = '.',
        string $thousandsSeparator = ',',
    ): string {
        $formatted = number_format((float) $number, $decimals, $decimalSeparator, $thousandsSeparator);

        if ($decimals <= 0 || $decimalSeparator === '') {
            return $formatted;
        }

        $formatted = rtrim($formatted, '0');

        return str_ends_with($formatted, $decimalSeparator)
            ? substr($formatted, 0, -strlen($decimalSeparator))
            : $formatted;
    }
}
