<?php

namespace App\Models;

use App\Database\Db;

final class Vehicle
{
    public static function findByCustomer(int $customerId): array
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'SELECT id,
                    customer_id,
                    license_plate,
                    brand,
                    model,
                    build_year,
                    color
             FROM vehicles
             WHERE customer_id = :customer_id
             ORDER BY id ASC'
        );
        $statement->execute(['customer_id' => $customerId]);

        return $statement->fetchAll();
    }

    public static function findByLicensePlateForCustomer(int $customerId, string $licensePlate): ?array
    {
        $normalizedPlate = strtoupper(preg_replace('/[\s-]+/', '', trim($licensePlate)) ?? '');
        if ($normalizedPlate === '') {
            return null;
        }

        $statement = Db::getInstance()->getConnection()->prepare(
            'SELECT id,
                    customer_id,
                    license_plate,
                    brand,
                    model,
                    build_year,
                    color
             FROM vehicles
             WHERE customer_id = :customer_id
               AND REPLACE(REPLACE(UPPER(license_plate), \' \', \'\'), \'-\', \'\') = :license_plate
             LIMIT 1'
        );
        $statement->execute([
            'customer_id' => $customerId,
            'license_plate' => $normalizedPlate,
        ]);
        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'customer_id' => (int) $row['customer_id'],
            'license_plate' => (string) $row['license_plate'],
            'brand' => (string) $row['brand'],
            'model' => (string) $row['model'],
        ];
    }
}
