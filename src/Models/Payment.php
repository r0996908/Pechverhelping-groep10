<?php

namespace App\Models;

use App\Database\Db;
use App\Services\MembershipPricing;
use PDO;
use Throwable;

final class Payment
{
    public static function create(int $customerId, int $membershipId): array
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

            if (!Membership::activate($connection, $membershipId)) {
                $connection->rollBack();
                return ['success' => false, 'reason' => 'already_paid'];
            }

            $connection->commit();

            return [
                'success' => true,
                'payment_id' => (int) $connection->lastInsertId(),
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
}
