<?php

namespace App\Models;

use App\Database\Db;
use App\Services\MembershipPricing;
use PDO;
use Throwable;

final class Payment
{
    /**
     * Betaalt een lidmaatschap en maakt het actief: allebei of geen van beide.
     */
    public static function payMembership(int $customerId, int $membershipId): array
    {
        $connection = Db::getInstance()->getConnection();
        $connection->beginTransaction();

        try {
            $statement = $connection->prepare(
                'SELECT id, customer_id, status, base_price_excl_vat,
                        discount_percent, vat_percent
                 FROM memberships
                 WHERE id = :membership_id
                 FOR UPDATE'
            );
            $statement->execute(['membership_id' => $membershipId]);
            $membership = $statement->fetch();

            if ($membership === false) {
                $connection->rollBack();
                return ['success' => false, 'reason' => 'not_found'];
            }

            if ((int) $membership['customer_id'] !== $customerId) {
                $connection->rollBack();
                return ['success' => false, 'reason' => 'forbidden'];
            }

            $paidStatement = $connection->prepare(
                'SELECT id
                 FROM payments
                 WHERE membership_id = :membership_id
                   AND type = :type
                   AND status = :status
                 LIMIT 1
                 FOR UPDATE'
            );
            $paidStatement->execute([
                'membership_id' => $membershipId,
                'type' => 'membership',
                'status' => 'paid',
            ]);

            if ($paidStatement->fetch() !== false || (string) $membership['status'] !== 'pending') {
                $connection->rollBack();
                return ['success' => false, 'reason' => 'already_paid'];
            }

            $pricing = MembershipPricing::calculate(
                (float) $membership['base_price_excl_vat'],
                (float) $membership['discount_percent'],
                (float) $membership['vat_percent']
            );

            $simulatedReference = 'SIM-' . $membershipId . '-' . bin2hex(random_bytes(8));

            $insert = $connection->prepare(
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
                    NULL,
                    :type,
                    :amount_excl_vat,
                    :vat_amount,
                    :amount_incl_vat,
                    :status,
                    :simulated_reference,
                    NOW()
                 )'
            );
            $insert->execute([
                'customer_id' => $customerId,
                'membership_id' => $membershipId,
                'type' => 'membership',
                'amount_excl_vat' => $pricing['price_excl_vat'],
                'vat_amount' => $pricing['vat_amount'],
                'amount_incl_vat' => $pricing['amount_incl_vat'],
                'status' => 'paid',
                'simulated_reference' => $simulatedReference,
            ]);

            $paymentId = (int) $connection->lastInsertId();

            if (!Membership::activate($connection, $membershipId)) {
                $connection->rollBack();
                return ['success' => false, 'reason' => 'already_paid'];
            }

            $connection->commit();

            return [
                'success' => true,
                'payment_id' => $paymentId,
                'simulated_reference' => $simulatedReference,
                'pricing' => $pricing,
            ];
        } catch (Throwable $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $exception;
        }
    }

    /**
     * De betaling van een extra oproep (vanaf de 4e). BreakdownCall::create() geeft zijn eigen transactie mee.
     */
    public static function createForExtraCall(array $data, ?PDO $connection = null): int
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
