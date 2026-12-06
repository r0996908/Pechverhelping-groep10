<?php

namespace App\Models;

use App\Database\Db;
use PDOException;

final class Vehicle
{
    public static function normalizeLicensePlate(string $licensePlate): string
    {
        return strtoupper(preg_replace('/[\s-]+/', '', trim($licensePlate)) ?? '');
    }

    public static function findByCustomer(int $customerId): array
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'SELECT id, customer_id, license_plate, brand, model, build_year, color, created_at
             FROM vehicles
             WHERE customer_id = :customer_id
             ORDER BY created_at DESC, id DESC'
        );
        $statement->execute(['customer_id' => $customerId]);

        return $statement->fetchAll();
    }

    public static function findByIdAndCustomer(int $id, int $customerId): ?array
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'SELECT id, customer_id, license_plate, brand, model, build_year, color, created_at
             FROM vehicles
             WHERE id = :id AND customer_id = :customer_id
             LIMIT 1'
        );
        $statement->execute([
            'id' => $id,
            'customer_id' => $customerId,
        ]);
        $vehicle = $statement->fetch();

        return $vehicle === false ? null : $vehicle;
    }

    public static function create(
        int $customerId,
        string $licensePlate,
        string $brand,
        string $model,
        ?int $buildYear,
        ?string $color
    ): int {
        $statement = Db::getInstance()->getConnection()->prepare(
            'INSERT INTO vehicles (
                customer_id, license_plate, brand, model, build_year, color
             ) VALUES (
                :customer_id, :license_plate, :brand, :model, :build_year, :color
             )'
        );
        $statement->execute([
            'customer_id' => $customerId,
            'license_plate' => self::normalizeLicensePlate($licensePlate),
            'brand' => $brand,
            'model' => $model,
            'build_year' => $buildYear,
            'color' => $color,
        ]);

        return (int) Db::getInstance()->getConnection()->lastInsertId();
    }

    public static function update(
        int $id,
        int $customerId,
        string $licensePlate,
        string $brand,
        string $model,
        ?int $buildYear,
        ?string $color
    ): bool {
        $statement = Db::getInstance()->getConnection()->prepare(
            'UPDATE vehicles
             SET license_plate = :license_plate,
                 brand = :brand,
                 model = :model,
                 build_year = :build_year,
                 color = :color
             WHERE id = :id AND customer_id = :customer_id'
        );
        $statement->execute([
            'id' => $id,
            'customer_id' => $customerId,
            'license_plate' => self::normalizeLicensePlate($licensePlate),
            'brand' => $brand,
            'model' => $model,
            'build_year' => $buildYear,
            'color' => $color,
        ]);

        return true;
    }

    public static function delete(int $id, int $customerId): bool
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'DELETE FROM vehicles
             WHERE id = :id AND customer_id = :customer_id'
        );
        $statement->execute([
            'id' => $id,
            'customer_id' => $customerId,
        ]);

        return $statement->rowCount() > 0;
    }

    public static function isUniqueViolation(PDOException $exception): bool
    {
        $driverCode = $exception->errorInfo[1] ?? null;
        return $driverCode === 1062;
    }

    public static function isForeignKeyViolation(PDOException $exception): bool
    {
        $driverCode = $exception->errorInfo[1] ?? null;
        return $driverCode === 1451 || $driverCode === 1452;
    }
}
