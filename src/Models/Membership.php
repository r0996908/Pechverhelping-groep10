<?php

namespace App\Models;

use App\Database\Db;

final class Membership
{
    public static function hasActive(int $customerId, int $vehicleId): bool
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'SELECT 1
             FROM memberships
             WHERE customer_id = :customer_id
               AND vehicle_id = :vehicle_id
               AND status = :active_status
               AND start_date <= CURDATE()
               AND end_date >= CURDATE()
             LIMIT 1'
        );
        $statement->execute([
            'customer_id' => $customerId,
            'vehicle_id' => $vehicleId,
            'active_status' => 'active',
        ]);

        return $statement->fetchColumn() !== false;
    }

    public static function createForVehicle(int $customerId, int $vehicleId): array
    {
        $connection = Db::getInstance()->getConnection();

        $vehicleStatement = $connection->prepare(
            'SELECT id
             FROM vehicles
             WHERE id = :vehicle_id
               AND customer_id = :customer_id
             LIMIT 1'
        );
        $vehicleStatement->execute([
            'vehicle_id' => $vehicleId,
            'customer_id' => $customerId,
        ]);
        if ($vehicleStatement->fetchColumn() === false) {
            throw new \InvalidArgumentException('Dit voertuig hoort niet bij jouw account.');
        }

        if (self::hasActive($customerId, $vehicleId)) {
            throw new \InvalidArgumentException('Dit voertuig heeft al een actief lidmaatschap.');
        }

        $existingStatement = $connection->prepare(
            'SELECT COUNT(*)
             FROM memberships
             WHERE customer_id = :customer_id'
        );
        $existingStatement->execute(['customer_id' => $customerId]);
        $discountPercent = (int) $existingStatement->fetchColumn() > 0 ? 15.00 : 0.00;
        $basePrice = 200.00;
        $price = $basePrice * (1 - ($discountPercent / 100));

        $connection->beginTransaction();
        try {
            $statement = $connection->prepare(
                'INSERT INTO memberships (
                    customer_id,
                    vehicle_id,
                    start_date,
                    end_date,
                    base_price_excl_vat,
                    discount_percent,
                    price_excl_vat,
                    vat_percent,
                    free_calls,
                    status
                 ) VALUES (
                    :customer_id,
                    :vehicle_id,
                    CURDATE(),
                    DATE_ADD(CURDATE(), INTERVAL 1 YEAR),
                    :base_price,
                    :discount_percent,
                    :price,
                    21.00,
                    3,
                    :active_status
                 )'
            );
            $statement->execute([
                'customer_id' => $customerId,
                'vehicle_id' => $vehicleId,
                'base_price' => $basePrice,
                'discount_percent' => $discountPercent,
                'price' => $price,
                'active_status' => 'active',
            ]);
            $membershipId = (int) $connection->lastInsertId();
            $connection->commit();
        } catch (\Throwable $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $exception;
        }

        return [
            'id' => $membershipId,
            'discount_percent' => $discountPercent,
            'price_excl_vat' => $price,
        ];
    }

    public static function findByCustomer(int $customerId): array
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'SELECT m.id,
                    m.customer_id,
                    m.vehicle_id,
                    m.start_date,
                    m.end_date,
                    m.status,
                    m.free_calls,
                    v.license_plate,
                    v.brand,
                    v.model
             FROM memberships m
             INNER JOIN vehicles v ON v.id = m.vehicle_id
             WHERE m.customer_id = :customer_id
             ORDER BY m.end_date DESC, m.id DESC'
        );
        $statement->execute(['customer_id' => $customerId]);

        return $statement->fetchAll();
    }

    public static function usedCalls(int $membershipId): int
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'SELECT COUNT(*)
             FROM breakdown_calls
             WHERE membership_id = :membership_id
               AND status <> :cancelled_status'
        );
        $statement->execute([
            'membership_id' => $membershipId,
            'cancelled_status' => 'cancelled',
        ]);

        return (int) $statement->fetchColumn();
    }

    public static function expireOutdated(): void
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'UPDATE memberships
             SET status = :expired_status
             WHERE end_date < CURDATE()
               AND status IN (:active_status, :pending_status)'
        );
        $statement->execute([
            'expired_status' => 'expired',
            'active_status' => 'active',
            'pending_status' => 'pending',
        ]);
    }
}
