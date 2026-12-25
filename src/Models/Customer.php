<?php

namespace App\Models;

use App\Database\Db;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

final class Customer
{
    public static function findById(int $userId): ?array
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'SELECT
                u.id,
                u.username,
                u.email,
                u.first_name,
                u.last_name,
                u.phone,
                c.billing_street,
                c.billing_number,
                c.billing_postal_code,
                c.billing_city,
                c.billing_country
             FROM users u
             LEFT JOIN customers c ON c.user_id = u.id
             WHERE u.id = :user_id
               AND u.role = :role
             LIMIT 1'
        );
        $statement->execute([
            'user_id' => $userId,
            'role' => 'customer',
        ]);
        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        return [
            'id' => (int) $row['id'],
            'username' => (string) $row['username'],
            'email' => (string) $row['email'],
            'first_name' => (string) $row['first_name'],
            'last_name' => (string) $row['last_name'],
            'phone' => (string) $row['phone'],
            'billing_street' => $row['billing_street'] === null ? '' : (string) $row['billing_street'],
            'billing_number' => $row['billing_number'] === null ? '' : (string) $row['billing_number'],
            'billing_postal_code' => $row['billing_postal_code'] === null ? '' : (string) $row['billing_postal_code'],
            'billing_city' => $row['billing_city'] === null ? '' : (string) $row['billing_city'],
            'billing_country' => $row['billing_country'] === null ? 'Belgie' : (string) $row['billing_country'],
        ];
    }

    public static function update(int $userId, array $data): void
    {
        $requiredFields = [
            'username',
            'email',
            'first_name',
            'last_name',
            'phone',
            'billing_street',
            'billing_number',
            'billing_postal_code',
            'billing_city',
            'billing_country',
        ];

        foreach ($requiredFields as $field) {
            if (!isset($data[$field]) || !is_string($data[$field])) {
                throw new InvalidArgumentException('Alle profielvelden zijn verplicht.');
            }
            $data[$field] = trim($data[$field]);
            if ($data[$field] === '') {
                throw new InvalidArgumentException('Alle profielvelden zijn verplicht.');
            }
        }

        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Vul een geldig e-mailadres in.');
        }

        $connection = Db::getInstance()->getConnection();

        $emailStatement = $connection->prepare(
            'SELECT 1
             FROM users
             WHERE email = :email
               AND id <> :user_id
             LIMIT 1'
        );
        $emailStatement->execute([
            'email' => $data['email'],
            'user_id' => $userId,
        ]);
        if ($emailStatement->fetchColumn() !== false) {
            throw new InvalidArgumentException('Dit e-mailadres wordt al door een andere gebruiker gebruikt.');
        }

        $usernameStatement = $connection->prepare(
            'SELECT 1
             FROM users
             WHERE username = :username
               AND id <> :user_id
             LIMIT 1'
        );
        $usernameStatement->execute([
            'username' => $data['username'],
            'user_id' => $userId,
        ]);
        if ($usernameStatement->fetchColumn() !== false) {
            throw new InvalidArgumentException('Deze gebruikersnaam wordt al gebruikt.');
        }

        $connection->beginTransaction();

        try {
            $userStatement = $connection->prepare(
                'UPDATE users
                 SET username = :username,
                     email = :email,
                     first_name = :first_name,
                     last_name = :last_name,
                     phone = :phone
                 WHERE id = :user_id
                   AND role = :role'
            );
            $userStatement->execute([
                'username' => $data['username'],
                'email' => $data['email'],
                'first_name' => $data['first_name'],
                'last_name' => $data['last_name'],
                'phone' => $data['phone'],
                'user_id' => $userId,
                'role' => 'customer',
            ]);

            if ($userStatement->rowCount() === 0) {
                $customerCheck = $connection->prepare(
                    'SELECT 1 FROM users WHERE id = :user_id AND role = :role LIMIT 1'
                );
                $customerCheck->execute(['user_id' => $userId, 'role' => 'customer']);
                if ($customerCheck->fetchColumn() === false) {
                    throw new RuntimeException('Het klantprofiel bestaat niet.');
                }
            }

            $customerStatement = $connection->prepare(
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
                 )
                 ON DUPLICATE KEY UPDATE
                    billing_street = VALUES(billing_street),
                    billing_number = VALUES(billing_number),
                    billing_postal_code = VALUES(billing_postal_code),
                    billing_city = VALUES(billing_city),
                    billing_country = VALUES(billing_country)'
            );
            $customerStatement->execute([
                'user_id' => $userId,
                'billing_street' => $data['billing_street'],
                'billing_number' => $data['billing_number'],
                'billing_postal_code' => $data['billing_postal_code'],
                'billing_city' => $data['billing_city'],
                'billing_country' => $data['billing_country'],
            ]);

            $connection->commit();
        } catch (Throwable $exception) {
            if ($connection->inTransaction()) {
                $connection->rollBack();
            }
            throw $exception;
        }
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
