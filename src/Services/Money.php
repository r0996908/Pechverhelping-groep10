<?php

namespace App\Services;

final class Money
{
    /**
     * Bedrag in euro, met centen enkel als het geen rond bedrag is: € 1.530 of € 96,80.
     */
    public static function format(float $amount): string
    {
        $cents = (int) round($amount * 100);
        $decimals = $cents % 100 === 0 ? 0 : 2;

        return ($cents < 0 ? '-' : '') . '€ ' . number_format(abs($cents) / 100, $decimals, ',', '.');
    }
}
