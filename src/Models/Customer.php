<?php

namespace App\Models;

use App\Database\Db;

final class Customer
{
    public static function findBillingAddress(int $userId): ?array
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'SELECT billing_street, billing_number, billing_postal_code,
                    billing_city, billing_country
             FROM customers
             WHERE user_id = :user_id
             LIMIT 1'
        );
        $statement->execute(['user_id' => $userId]);
        $row = $statement->fetch();

        return $row === false ? null : $row;
    }

    public static function hasBillingAddress(int $userId): bool
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'SELECT 1
             FROM customers
             WHERE user_id = :user_id
             LIMIT 1'
        );
        $statement->execute(['user_id' => $userId]);

        return $statement->fetchColumn() !== false;
    }

    public static function saveBillingAddress(
        int $userId,
        string $street,
        string $number,
        string $postalCode,
        string $city,
        string $country
    ): void {
        $statement = Db::getInstance()->getConnection()->prepare(
            'INSERT INTO customers (
                user_id,
                billing_street,
                billing_number,
                billing_postal_code,
                billing_city,
                billing_country
             ) VALUES (
                :user_id,
                :billing_street,
                :billing_number,
                :billing_postal_code,
                :billing_city,
                :billing_country
             )'
        );
        $statement->execute([
            'user_id' => $userId,
            'billing_street' => $street,
            'billing_number' => $number,
            'billing_postal_code' => $postalCode,
            'billing_city' => $city,
            'billing_country' => $country,
        ]);
    }
}
