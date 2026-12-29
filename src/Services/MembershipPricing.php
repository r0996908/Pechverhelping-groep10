<?php

namespace App\Services;

final class MembershipPricing
{
    public const BASE_PRICE_EXCL_VAT = 200.00;
    public const EXTRA_VEHICLE_DISCOUNT_PERCENT = 15.00;
    public const VAT_PERCENT = 21.00;

    public static function calculate(
        float $basePriceExclVat = self::BASE_PRICE_EXCL_VAT,
        float $discountPercent = 0.00,
        float $vatPercent = self::VAT_PERCENT
    ): array {
        $discountAmount = round($basePriceExclVat * $discountPercent / 100, 2);
        $priceExclVat = round($basePriceExclVat - $discountAmount, 2);
        $vatAmount = round($priceExclVat * $vatPercent / 100, 2);

        return [
            'base_price_excl_vat' => round($basePriceExclVat, 2),
            'discount_percent' => round($discountPercent, 2),
            'price_excl_vat' => $priceExclVat,
            'vat_percent' => round($vatPercent, 2),
            'vat_amount' => $vatAmount,
            'amount_incl_vat' => round($priceExclVat + $vatAmount, 2),
        ];
    }

    public static function calculateExtraVehicle(): array
    {
        return self::calculate(
            self::BASE_PRICE_EXCL_VAT,
            self::EXTRA_VEHICLE_DISCOUNT_PERCENT
        );
    }
}
