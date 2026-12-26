<?php

require __DIR__ . '/vendor/autoload.php';

use App\Services\MembershipPricing;

$cases = [
    1 => ['20000', 0.0, '20000'],
    2 => ['20000', 15.0, '17000'],
    3 => ['20000', 15.0, '17000'],
];

$failed = false;

foreach ($cases as $membershipNumber => $expected) {
    $result = MembershipPricing::calculate($membershipNumber);
    $actual = [
        (string) $result['base_price_excl_vat_cents'],
        (float) $result['discount_percent'],
        (string) $result['price_excl_vat_cents'],
    ];
    $pass = $actual === $expected;
    echo sprintf(
        "Lidmaatschap %d: %s (verwacht €%s, korting %s%%, resultaat €%s)\n",
        $membershipNumber,
        $pass ? 'OK' : 'FOUT',
        number_format(((int) $actual[0]) / 100, 2, ',', '.'),
        number_format((float) $actual[1], 0),
        number_format(((int) $actual[2]) / 100, 2, ',', '.')
    );
    $failed = $failed || !$pass;
}

exit($failed ? 1 : 0);
