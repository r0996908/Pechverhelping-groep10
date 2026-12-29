<?php

namespace App\Models;

use App\Database\Db;
use PDO;

final class Membership
{
    public static function activate(PDO $connection, int $membershipId): bool
    {
        $statement = $connection->prepare(
            'UPDATE memberships
             SET status = :active_status
             WHERE id = :membership_id
               AND status = :pending_status'
        );
        $statement->execute([
            'active_status' => 'active',
            'membership_id' => $membershipId,
            'pending_status' => 'pending',
        ]);

        return $statement->rowCount() === 1;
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
                    m.base_price_excl_vat,
                    m.discount_percent,
                    m.price_excl_vat,
                    m.vat_percent,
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

    public static function findActiveByVehicle(int $customerId, int $vehicleId): ?array
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'SELECT m.id,
                    m.customer_id,
                    m.vehicle_id,
                    m.start_date,
                    m.end_date,
                    m.status,
                    m.free_calls,
                    m.price_excl_vat,
                    v.license_plate,
                    v.brand,
                    v.model
             FROM memberships m
             INNER JOIN vehicles v ON v.id = m.vehicle_id
             WHERE m.customer_id = :customer_id
               AND m.vehicle_id = :vehicle_id
               AND m.status = :active_status
               AND m.start_date <= CURDATE()
               AND m.end_date >= CURDATE()
             LIMIT 1'
        );
        $statement->execute([
            'customer_id' => $customerId,
            'vehicle_id' => $vehicleId,
            'active_status' => 'active',
        ]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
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
