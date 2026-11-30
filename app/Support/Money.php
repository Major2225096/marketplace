<?php

namespace App\Support;

class Money
{
    public static function format(int $cents, ?string $currency = null): string
    {
        $currency = strtoupper($currency ?? config('marketplace.currency'));
        $symbol = match ($currency) {
            'USD', 'CAD', 'AUD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            default => $currency.' ',
        };
        $sign = $cents < 0 ? '-' : '';

        return $sign.$symbol.number_format(abs($cents) / 100, 2);
    }

    /** "12.34" -> 1234 */
    public static function toCents(string|float|int|null $value): int
    {
        return (int) round(((float) $value) * 100);
    }
}
