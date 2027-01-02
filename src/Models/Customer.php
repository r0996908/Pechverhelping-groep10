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
    private int $userId;
    private string $firstName;
    private string $lastName;
    private string $email;
    private string $billingStreet;
    private string $billingNumber;
    private string $billingPostalCode;
    private string $billingCity;
    private string $billingCountry;
    private int $callCount;
    private array $vehicles;

    public function __construct(
        int $userId,
        string $firstName,
        string $lastName,
        string $email,
        string $billingStreet = '',
        string $billingNumber = '',
        string $billingPostalCode = '',
        string $billingCity = '',
        string $billingCountry = '',
        int $callCount = 0,
        array $vehicles = []
    ) {
        $this->userId = $userId;
        $this->firstName = $firstName;
        $this->lastName = $lastName;
        $this->email = $email;
        $this->billingStreet = $billingStreet;
        $this->billingNumber = $billingNumber;
        $this->billingPostalCode = $billingPostalCode;
        $this->billingCity = $billingCity;
        $this->billingCountry = $billingCountry;
        $this->callCount = $callCount;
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
            $customer = new self(
                (int) $rows[0]['user_id'],
                (string) $rows[0]['first_name'],
                (string) $rows[0]['last_name'],
                (string) $rows[0]['email']
            );
            $customer->setCallCount((int) $rows[0]['call_count']);
            $customer->setVehicles(self::createVehicles($rows));
            $customers[] = $customer;
        }

        return $customers;
    }

    /**
     * Een klant met het facturatieadres. Null zolang het facturatieadres niet is ingevuld.
     */
    // was: public static function findById(int $userId): ?array
public static function findProfileById(int $userId): ?array
    {
        $statement = Db::getInstance()->getConnection()->prepare(
            'SELECT u.id, u.first_name, u.last_name, u.email,
                    c.billing_street, c.billing_number, c.billing_postal_code,
                    c.billing_city, c.billing_country
             FROM customers c
             INNER JOIN users u ON u.id = c.user_id
             WHERE c.user_id = :user_id
             LIMIT 1'
        );
        $statement->execute(['user_id' => $userId]);
        $row = $statement->fetch();

        if ($row === false) {
            return null;
        }

        return new self(
            (int) $row['id'],
            (string) $row['first_name'],
            (string) $row['last_name'],
            (string) $row['email'],
            (string) $row['billing_street'],
            (string) $row['billing_number'],
            (string) $row['billing_postal_code'],
            (string) $row['billing_city'],
            (string) $row['billing_country']
        );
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

    /**
     * Zonder voertuig geeft de query één rij met een leeg voertuig: die telt niet mee.
     *
     * @return Vehicle[]
     */
    private static function createVehicles(array $rows): array
    {
        $vehicles = [];
        foreach ($rows as $row) {
            if ($row['vehicle_id'] !== null) {
                $vehicles[] = new Vehicle(
                    (int) $row['vehicle_id'],
                    (int) $row['user_id'],
                    (string) $row['license_plate'],
                    (string) $row['brand'],
                    (string) $row['model'],
                    $row['membership_status']
                );
            }
        }

        return $vehicles;
    }

    public function getFullName(): string
    {
        return $this->firstName . ' ' . $this->lastName;
    }

    /**
     * Het facturatieadres op één regel, bv. "Meir 12, 2000 Antwerpen".
     */
    public function getBillingAddress(): string
    {
        return $this->billingStreet . ' ' . $this->billingNumber . ', '
            . $this->billingPostalCode . ' ' . $this->billingCity;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function setUserId(int $userId): void
    {
        $this->userId = $userId;
    }

    public function getFirstName(): string
    {
        return $this->firstName;
    }

    public function setFirstName(string $firstName): void
    {
        $this->firstName = $firstName;
    }

    public function getLastName(): string
    {
        return $this->lastName;
    }

    public function setLastName(string $lastName): void
    {
        $this->lastName = $lastName;
    }

    public function getEmail(): string
    {
        return $this->email;
    }

    public function setEmail(string $email): void
    {
        $this->email = $email;
    }

    public function getBillingStreet(): string
    {
        return $this->billingStreet;
    }

    public function setBillingStreet(string $billingStreet): void
    {
        $this->billingStreet = $billingStreet;
    }

    public function getBillingNumber(): string
    {
        return $this->billingNumber;
    }

    public function setBillingNumber(string $billingNumber): void
    {
        $this->billingNumber = $billingNumber;
    }

    public function getBillingPostalCode(): string
    {
        return $this->billingPostalCode;
    }

    public function setBillingPostalCode(string $billingPostalCode): void
    {
        $this->billingPostalCode = $billingPostalCode;
    }

    public function getBillingCity(): string
    {
        return $this->billingCity;
    }

    public function setBillingCity(string $billingCity): void
    {
        $this->billingCity = $billingCity;
    }

    public function getBillingCountry(): string
    {
        return $this->billingCountry;
    }

    public function setBillingCountry(string $billingCountry): void
    {
        $this->billingCountry = $billingCountry;
    }

    public function getCallCount(): int
    {
        return $this->callCount;
    }

    public function setCallCount(int $callCount): void
    {
        $this->callCount = $callCount;
    }

    /**
     * @return Vehicle[]
     */
    public function getVehicles(): array
    {
        return $this->vehicles;
    }

    /**
     * @param Vehicle[] $vehicles
     */
    public function setVehicles(array $vehicles): void
    {
        $this->vehicles = $vehicles;
    }
}
