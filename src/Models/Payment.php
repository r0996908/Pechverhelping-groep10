<?php

namespace App\Models;

use App\Database\Db;
use PDO;

final class Payment
{
    public static function create(array $data, ?PDO $connection = null): int
    {
        $connection ??= Db::getInstance()->getConnection();
        $amountExclVat = round((float) $data['amount_excl_vat'], 2);
        $vatPercent = 21.0;
        $vatAmount = round($amountExclVat * $vatPercent / 100, 2);
        $amountInclVat = round($amountExclVat + $vatAmount, 2);

        $statement = $connection->prepare(
            'INSERT INTO payments (
                customer_id,
                membership_id,
                call_id,
                type,
                amount_excl_vat,
                vat_amount,
                amount_incl_vat,
                status,
                simulated_reference,
                paid_at
             ) VALUES (
                :customer_id,
                :membership_id,
                :call_id,
                :type,
                :amount_excl_vat,
                :vat_amount,
                :amount_incl_vat,
                :status,
                :simulated_reference,
                NOW()
             )'
        );
        $statement->execute([
            'customer_id' => (int) $data['customer_id'],
            'membership_id' => isset($data['membership_id']) ? (int) $data['membership_id'] : null,
            'call_id' => isset($data['call_id']) ? (int) $data['call_id'] : null,
            'type' => (string) ($data['type'] ?? 'extra_call'),
            'amount_excl_vat' => $amountExclVat,
            'vat_amount' => $vatAmount,
            'amount_incl_vat' => $amountInclVat,
            'status' => 'paid',
            'simulated_reference' => 'SIM-CALL-' . str_pad((string) ($data['call_id'] ?? 0), 4, '0', STR_PAD_LEFT),
        ]);

        return (int) $connection->lastInsertId();
    }
}
