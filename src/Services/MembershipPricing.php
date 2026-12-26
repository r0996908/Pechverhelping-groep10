<?php

namespace App\Services;

use InvalidArgumentException;

final class MembershipPricing
{
    private const BASE_PRICE_CENTS = 20000;
    private const EXTRA_VEHICLE_DISCOUNT_PERCENT = 15;

    public static function calculate(int $membershipNumber): array
    {
        if ($membershipNumber < 1) {
            throw new InvalidArgumentException('Het lidmaatschapsnummer moet minstens 1 zijn.');
        }

        $discountPercent = $membershipNumber === 1
            ? 0.0
            : (float) self::EXTRA_VEHICLE_DISCOUNT_PERCENT;
        $discountCents = $membershipNumber === 1
            ? 0
            : (int) round(self::BASE_PRICE_CENTS * self::EXTRA_VEHICLE_DISCOUNT_PERCENT / 100);

        return [
            'base_price_excl_vat_cents' => self::BASE_PRICE_CENTS,
            'discount_percent' => $discountPercent,
            'price_excl_vat_cents' => self::BASE_PRICE_CENTS - $discountCents,
        ];
    }
}
