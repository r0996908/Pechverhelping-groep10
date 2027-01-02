<?php

namespace App\Models;

use App\Database\Db;

final class Customer
{
    private int $userId;
    private string $firstName;
    private string $lastName;
    private string $email;
    private int $callCount;
    private array $vehicles;

    private function __construct(array $row, array $vehicles)
    {
        $this->userId = (int) $row['user_id'];
        $this->firstName = (string) $row['first_name'];
        $this->lastName = (string) $row['last_name'];
        $this->email = (string) $row['email'];
        $this->callCount = (int) $row['call_count'];
        $this->vehicles = $vehicles;
    }

    /**
     * Alle klanten voor de admin, ook zonder voertuig, lidmaatschap of oproep.
     *
     * De oproepen worden eerst per klant geteld en dan pas gekoppeld: anders telt elke oproep
     * één keer per voertuig mee. De query geeft één rij per voertuig, met het actieve lidmaatschap
     * of anders het laatste. Daarna worden de rijen per klant samengenomen.
     *
     * @return self[]
     */
    public static function findAllWithStats(): array
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'SELECT u.id AS user_id, u.first_name, u.last_name, u.email,
                    COALESCE(c.call_count, 0) AS call_count,
                    v.id AS vehicle_id, v.license_plate, v.brand, v.model,
                    m.status AS membership_status
             FROM users u
             LEFT JOIN (
                 SELECT customer_id, COUNT(*) AS call_count
                 FROM breakdown_calls
                 GROUP BY customer_id
             ) c ON c.customer_id = u.id
             LEFT JOIN vehicles v ON v.customer_id = u.id
             LEFT JOIN memberships m ON m.id = (
                 SELECT latest.id
                 FROM memberships latest
                 WHERE latest.vehicle_id = v.id
                 ORDER BY latest.status = :active_status DESC, latest.end_date DESC, latest.id DESC
                 LIMIT 1
             )
             WHERE u.role = :role
             ORDER BY u.first_name, u.last_name, u.id, v.id'
        );
        $statement->execute(['active_status' => 'active', 'role' => 'customer']);

        $rowsByCustomer = [];
        foreach ($statement->fetchAll() as $row) {
            $rowsByCustomer[$row['user_id']][] = $row;
        }

        $customers = [];
        foreach ($rowsByCustomer as $rows) {
            $vehicles = array_filter($rows, static fn (array $row): bool => $row['vehicle_id'] !== null);
            $customers[] = new self($rows[0], array_values($vehicles));
        }

        return $customers;
    }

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

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getFullName(): string
    {
        return $this->firstName . ' ' . $this->lastName;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function getCallCount(): int
    {
        return $this->callCount;
    }

    /**
     * @return array[] per voertuig: license_plate, brand, model en membership_status (null zonder lidmaatschap)
     */
    public function getVehicles(): array
    {
        return $this->vehicles;
    }
}
